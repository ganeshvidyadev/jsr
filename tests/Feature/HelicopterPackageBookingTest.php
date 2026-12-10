<?php

namespace Tests\Feature;

use App\Enums\BookingType;
use App\Enums\FlightStatus;
use App\Enums\OperatorStatus;
use App\Enums\UserRole;
use App\Mail\CustomerPackageBookingApprovedMail;
use App\Mail\TemplatedBookingMail;
use App\Mail\VendorPackageBookingConfirmedMail;
use App\Mail\VendorPackageBookingRequestedMail;
use App\Models\Aircraft;
use App\Models\AircraftType;
use App\Models\HelicopterPackage;
use App\Models\JsrBooking;
use App\Models\Operator;
use App\Models\User;
use Database\Seeders\HelicopterPackageSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HelicopterPackageBookingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->seed(HelicopterPackageSeeder::class);
    }

    protected function createUser(UserRole $role, array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $user->assignRole($role->value);

        return $user;
    }

    public function test_packages_index_displays_all_packages_with_broker_margin_included(): void
    {
        // Margin service sets 10% standard margin
        $response = $this->get(route('packages.index'));

        $response->assertOk()
            ->assertSee('Char Dham Yatra by Helicopter')
            ->assertSee('Shadi Flower Varsha & Dulha / Dulhan Entry')
            ->assertSee('Executive & Leisure Travel Charter')
            ->assertSee('Election Campaign & Political Tour Flying');
    }

    public function test_wedding_entry_package_detail_displays_warning_and_route(): void
    {
        $weddingPkg = HelicopterPackage::where('package_type', 'wedding_entry')->firstOrFail();

        $response = $this->get(route('packages.show', $weddingPkg->slug));

        $response->assertOk()
            ->assertSee('Nearest Base Helipad Pickup')
            ->assertSee('Actual Marriage Venue')
            ->assertSee('Return Ferry to Pickup Base')
            ->assertSee('Location permission expenses')
            ->assertSee('EXCLUDED');
    }

    public function test_customer_booking_submission_auto_creates_user_and_sends_vendor_mail(): void
    {
        Mail::fake();

        $chardham = HelicopterPackage::where('package_type', 'chardham_yatra')->firstOrFail();

        $response = $this->post(route('packages.book', $chardham), [
            'customer_name' => 'Aarav Singhania',
            'customer_email' => 'aarav@singhania-group.com',
            'customer_phone' => '+91 98111 22233',
            'origin_helipad' => 'Delhi Airport',
            'destination_venue' => 'Char Dham 4-Shrine Circuit',
            'departure_date' => now()->addDays(5)->format('Y-m-d'),
            'departure_time' => '07:30 AM',
            'passengers' => 5,
            'special_notes' => 'Senior citizen priority boarding required',
        ]);

        $this->assertDatabaseHas('jsr_booking', [
            'booking_type' => 'package',
            'email' => 'aarav@singhania-group.com',
            'status' => FlightStatus::OperatorApprovalPending->value,
        ]);

        $booking = JsrBooking::where('email', 'aarav@singhania-group.com')->firstOrFail();
        $this->assertSame('Delhi Airport', $booking->pickup['name']);
        $this->assertSame('Char Dham 4-Shrine Circuit', $booking->dropoff['name']);
        $this->assertSame('07:30', $booking->departure_at->format('H:i'));
        $response->assertRedirect(route('packages.confirmation', $booking));

        // Verify User was auto-created and given Customer role
        $user = User::where('email', 'aarav@singhania-group.com')->firstOrFail();
        $this->assertTrue($user->hasRole('customer'));

        // Verify Customer record exists and is linked
        $this->assertDatabaseHas('customers', [
            'email' => 'aarav@singhania-group.com',
            'user_id' => $user->id,
        ]);

        // Verify vendor notification mail was sent
        Mail::assertSent(VendorPackageBookingRequestedMail::class);
    }

    public function test_vendor_approval_dispatches_customer_payment_email(): void
    {
        Mail::fake();

        $vendorUser = $this->createUser(UserRole::Operator);
        $operator = Operator::factory()->create(['user_id' => $vendorUser->id]);

        $booking = JsrBooking::factory()->package()->create([
            'operator_id' => $operator->id,
            'status' => FlightStatus::OperatorApprovalPending,
            'email' => 'client@luxury.in',
            'total_amount' => 150000.00,
        ]);

        $response = $this->actingAs($vendorUser)
            ->post(route('admin.package-bookings.approve', $booking), [
                'vendor_notes' => 'Helicopter tail VT-JSR assigned for mission.',
            ]);

        $response->assertRedirect(route('admin.package-bookings.show', $booking));

        $booking->refresh();
        $this->assertSame(FlightStatus::PaymentPending, $booking->status);

        // Verify customer received approval email with payment link
        Mail::assertSent(CustomerPackageBookingApprovedMail::class, function ($mail) use ($booking) {
            return $mail->hasTo($booking->email);
        });
    }

    public function test_customer_payment_confirms_slot_re_notifies_vendor_and_generates_invoice_pdf(): void
    {
        Mail::fake();

        $customer = $this->createUser(UserRole::Customer, ['email' => 'priya@delhi.org']);
        $booking = JsrBooking::factory()->package()->create([
            'user_id' => $customer->id,
            'customer_name' => 'Priya Patel',
            'email' => 'priya@delhi.org',
            'status' => FlightStatus::PaymentPending,
            'payment_status' => 'pending',
            'total_amount' => 200000.00,
            'flight_hours' => 2.0,
            'hourly_rate' => 90000.00,
            'base_amount' => 180000.00,
            'margin_amount' => 20000.00,
        ]);

        // Customer completes payment
        $response = $this->actingAs($customer)
            ->post(route('packages.simulate-payment', $booking));

        $response->assertRedirect(route('customer.orders.index'))
            ->assertSessionHas('status');

        $booking->refresh();
        $this->assertTrue($booking->isPaid());
        $this->assertSame(FlightStatus::BookingConfirmed, $booking->status);
        $this->assertNotNull($booking->paid_at);

        // Vendor re-notified
        Mail::assertSent(VendorPackageBookingConfirmedMail::class);

        // Customer downloads Tax Invoice PDF
        $pdfResponse = $this->actingAs($customer)
            ->get(route('customer.orders.package-invoice', $booking));

        $pdfResponse->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // Customer views orders portal
        $ordersResponse = $this->actingAs($customer)
            ->get(route('customer.orders.index'));

        $ordersResponse->assertOk()
            ->assertSee($booking->booking_number)
            ->assertSee('Download Invoice (PDF)');
    }

    public function test_admin_package_create_and_edit_pages_load_active_operators(): void
    {
        $admin = $this->createUser(UserRole::Admin);
        $verifiedOperator = Operator::factory()->create([
            'company_name' => 'Skyline Verified Aviation',
            'status' => OperatorStatus::Verified,
        ]);
        $inactiveOperator = Operator::factory()->create([
            'company_name' => 'Grounded Inactive Aviation',
            'status' => OperatorStatus::Inactive,
        ]);
        $package = HelicopterPackage::firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.packages.create'))
            ->assertOk()
            ->assertSee($verifiedOperator->company_name)
            ->assertDontSee($inactiveOperator->company_name);

        $this->actingAs($admin)
            ->get(route('admin.packages.edit', $package))
            ->assertOk()
            ->assertSee($verifiedOperator->company_name)
            ->assertDontSee($inactiveOperator->company_name);
    }

    public function test_public_pages_show_updated_labels_get_custom_quote_and_hide_verified_fleet(): void
    {
        $this->assertFileDoesNotExist(base_path('index.html'));
        $this->assertFileDoesNotExist(public_path('index.html'));

        $this->get('/')
            ->assertOk()
            ->assertSee('Safe &amp; Secure Booking', false)
            ->assertSee('Payment is confirmed only after operator clearance. Full refund on cancellation due to weather or technical reasons.')
            ->assertSee('Get Custom Quote')
            ->assertSee('Sign In')
            ->assertDontSee('Sign In (OTP)')
            ->assertDontSee('Safe Escrow Booking')
            ->assertDontSee('id="fleet"', false)
            ->assertDontSee('href="#fleet"', false)
            ->assertDontSee('A helicopter for every mission');

        $this->get(route('packages.index'))
            ->assertOk()
            ->assertSee('Get Custom Quote')
            ->assertDontSee('₹')
            ->assertSee('Sign In')
            ->assertDontSee('Sign In (OTP)');

        $namedType = AircraftType::query()->create(['name' => 'Airbus H125', 'seat_capacity' => 5, 'max_range_km' => 630, 'is_active' => true]);
        $blankType = AircraftType::query()->create(['name' => '', 'seat_capacity' => 4, 'max_range_km' => 500, 'is_active' => true]);

        Aircraft::factory()->create([
            'aircraft_type_id' => $namedType->id,
            'registration_number' => 'VT-H125',
            'hourly_price' => 75000,
            'status' => 'active',
        ]);
        Aircraft::factory()->create([
            'aircraft_type_id' => $blankType->id,
            'registration_number' => 'VT-BLANK',
            'hourly_price' => 65000,
            'status' => 'active',
        ]);

        $chardham = HelicopterPackage::where('package_type', 'chardham_yatra')->firstOrFail();

        $this->get(route('packages.show', $chardham->slug))
            ->assertOk()
            ->assertSee('Airbus H125 (VT-H125)')
            ->assertDontSee('VT-BLANK')
            ->assertDontSee('<div style="font-weight: 700; color: var(--navy);"> ()</div>', false)
            ->assertSee('Get Custom Quote')
            ->assertDontSee('₹')
            ->assertSee('Sign In')
            ->assertDontSee('Sign In (OTP)');
    }

    public function test_admin_can_upload_replace_and_remove_package_thumbnail_image(): void
    {
        Storage::fake('public');
        $admin = $this->createUser(UserRole::Admin);
        $package = HelicopterPackage::firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.packages.edit', $package))
            ->assertOk()
            ->assertSee('name="thumbnail_image"', false)
            ->assertSee('enctype="multipart/form-data"', false);

        $file = UploadedFile::fake()->image('chardham-thumb.png', 800, 500);

        $this->actingAs($admin)
            ->put(route('admin.packages.update', $package), [
                'name' => $package->name,
                'package_type' => $package->package_type,
                'description' => $package->description,
                'hourly_price' => $package->hourly_price,
                'total_flight_hours' => $package->total_flight_hours,
                'pricing_model' => $package->pricing_model,
                'thumbnail_image' => $file,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.packages.index'));

        $package->refresh();
        $this->assertNotNull($package->featured_image);
        $this->assertStringStartsWith('/storage/package-thumbnails/', $package->featured_image);

        $storedPath = substr($package->featured_image, strlen('/storage/'));
        Storage::disk('public')->assertExists($storedPath);

        $this->get(route('packages.show', $package->slug))
            ->assertOk()
            ->assertSee($package->featured_image, false);

        // Removing the thumbnail clears featured_image and deletes the stored file
        $this->actingAs($admin)
            ->put(route('admin.packages.update', $package), [
                'name' => $package->name,
                'package_type' => $package->package_type,
                'description' => $package->description,
                'hourly_price' => $package->hourly_price,
                'total_flight_hours' => $package->total_flight_hours,
                'pricing_model' => $package->pricing_model,
                'remove_thumbnail' => '1',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.packages.index'));

        $this->assertNull($package->fresh()->featured_image);
        Storage::disk('public')->assertMissing($storedPath);
    }

    public function test_package_razorpay_order_and_signature_verification_confirms_booking_and_sends_emails(): void
    {
        Mail::fake();
        config([
            'services.razorpay.key_id' => 'rzp_test_pkg',
            'services.razorpay.key_secret' => 'pkg_secret',
        ]);

        $customer = $this->createUser(UserRole::Customer, ['email' => 'pkg-pay@delhi.org']);
        $operator = Operator::factory()->create(['email' => 'vendor-ops@heli.test', 'status' => OperatorStatus::Verified]);
        $package = HelicopterPackage::firstOrFail();

        $booking = JsrBooking::factory()->create([
            'booking_type' => BookingType::Package,
            'helicopter_package_id' => $package->id,
            'operator_id' => $operator->id,
            'user_id' => $customer->id,
            'customer_name' => 'Aarav Mehta',
            'email' => 'pkg-pay@delhi.org',
            'status' => FlightStatus::PaymentPending,
            'payment_status' => 'pending',
            'total_amount' => 250000.00,
            'flight_hours' => 2.5,
            'hourly_rate' => 95000.00,
            'base_amount' => 237500.00,
            'margin_amount' => 12500.00,
        ]);

        $this->actingAs($customer)
            ->get(route('packages.confirmation', $booking))
            ->assertOk()
            ->assertSee('Pay ₹250,000.00 Securely with Razorpay');

        Http::fake([
            'https://api.razorpay.com/v1/orders' => fn ($req) => Http::response([
                'id' => 'order_pkg_123',
                'amount' => $req['amount'],
                'currency' => $req['currency'],
                'receipt' => $req['receipt'],
            ]),
            'https://api.razorpay.com/v1/payments/pay_pkg_456' => Http::response([
                'id' => 'pay_pkg_456',
                'order_id' => 'order_pkg_123',
                'amount' => 25000000,
                'currency' => 'INR',
                'status' => 'captured',
                'captured' => true,
            ]),
        ]);

        $this->actingAs($customer)
            ->postJson(route('packages.razorpay-order', $booking))
            ->assertOk()
            ->assertJsonPath('order_id', 'order_pkg_123')
            ->assertJsonPath('amount', 25000000);

        $signature = hash_hmac('sha256', 'order_pkg_123|pay_pkg_456', 'pkg_secret');

        $this->actingAs($customer)
            ->post(route('packages.razorpay-verify', $booking), [
                'razorpay_order_id' => 'order_pkg_123',
                'razorpay_payment_id' => 'pay_pkg_456',
                'razorpay_signature' => $signature,
            ])
            ->assertRedirect(route('customer.orders.index'));

        $booking->refresh();
        $this->assertTrue($booking->isPaid());
        $this->assertSame(FlightStatus::BookingConfirmed, $booking->status);
        $this->assertSame('pay_pkg_456', $booking->payment_reference);
        $this->assertNotNull($booking->invoice_number);

        Mail::assertSent(VendorPackageBookingConfirmedMail::class, fn ($m) => $m->hasTo('vendor-ops@heli.test'));
        Mail::assertSent(TemplatedBookingMail::class, fn ($m) => $m->hasTo('pkg-pay@delhi.org'));
    }
}
