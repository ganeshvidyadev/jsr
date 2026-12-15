<?php

namespace Tests\Feature;

use App\Enums\FlightStatus;
use App\Enums\UserRole;
use App\Mail\FlightDeliveryMail;
use App\Models\Aircraft;
use App\Models\AviationService;
use App\Models\JsrBooking;
use App\Models\Location;
use App\Models\Operator;
use App\Models\User;
use App\Services\FlightWorkflowService;
use Database\Seeders\CommunicationTemplateSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ManualPaymentAndVendorPayoutTest extends TestCase
{
    use RefreshDatabase;

    private Operator $operator;

    private Aircraft $aircraft;

    private AviationService $service;

    private Location $pickup;

    private Location $dropoff;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->startOfDay()->addHours(8));
        $this->seed(RolePermissionSeeder::class);
        $this->seed(CommunicationTemplateSeeder::class);

        $operatorUser = User::factory()->create();
        $operatorUser->assignRole(UserRole::Operator->value);

        $this->operator = Operator::factory()->create([
            'status' => 'verified',
            'company_name' => 'Himalaya Rotors Pvt Ltd',
            'email' => 'ops@himalayarotors.test',
            'user_id' => $operatorUser->id,
        ]);

        $this->pickup = Location::factory()->create([
            'name' => 'Delhi Heliport',
            'latitude' => 28.7,
            'longitude' => 77.1,
            'location_type' => 'airport',
        ]);
        $this->dropoff = Location::factory()->create([
            'name' => 'Dehradun Helipad',
            'latitude' => 30.3,
            'longitude' => 78.0,
            'location_type' => 'airport',
        ]);
        $this->service = AviationService::factory()->create(['name' => 'VIP Charter']);
        $this->aircraft = Aircraft::factory()->create([
            'operator_id' => $this->operator->id,
            'hourly_price' => '100000.00',
            'minimum_hours' => '2.00',
            'cruise_speed_kmh' => 200,
            'maximum_passenger_weight_kg' => 500,
            'maximum_baggage_kg' => 50,
            'base_location_id' => $this->pickup->id,
        ]);
        $this->aircraft->services()->attach($this->service);
    }

    private function createUser(UserRole $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role->value);

        return $user;
    }

    private function createVendorApprovedQuotation(): JsrBooking
    {
        $workflow = app(FlightWorkflowService::class);
        $quotation = $workflow->estimate([
            'aviation_service_id' => $this->service->id,
            'aircraft_type_id' => $this->aircraft->aircraft_type_id,
            'trip_type' => 'one-way',
            'stops' => [
                ['location_id' => $this->pickup->id],
                ['location_id' => $this->dropoff->id],
            ],
            'departure_date' => now()->addDays(4)->toDateString(),
            'departure_time' => '11:00',
            'passengers' => 4,
            'passenger_weight_kg' => '260',
            'baggage_kg' => '20',
            'customer_name' => 'Vikramaditya Singh',
            'email' => 'vikram@client.test',
            'mobile' => '9810012345',
        ]);
        $workflow->submit($quotation);

        $assignment = $quotation->assignments()->firstOrFail();
        $workflow->review($assignment, [
            'decision' => 'approve',
            'aircraft_id' => $this->aircraft->id,
            'hourly_price' => '110000.00',
            'flight_hours' => 1.5,
            'ferry_hours' => 0.5,
            'availability_confirmed' => true,
            'valid_until' => now()->addDay()->format('Y-m-d H:i:s'),
            'notes' => 'Operator approved availability.',
            'charges' => [
                'positioning' => '50000.00',
                'landing' => '5000.00',
                'brokerage' => '25000.00',
                'tax' => '0.00',
            ],
        ]);

        return $quotation->refresh();
    }

    public function test_only_admin_and_super_admin_can_mark_payment_done_and_pay_vendor(): void
    {
        $quotation = $this->createVendorApprovedQuotation();

        foreach ([UserRole::Sales, UserRole::Operations, UserRole::Accounts, UserRole::Operator, UserRole::Customer] as $role) {
            $user = $this->createUser($role);
            $this->actingAs($user)
                ->post(route('admin.flights.mark-payment-done', $quotation), [
                    'payment_method' => 'bank_transfer',
                    'payment_reference' => 'UTR-UNAUTH-1',
                ])
                ->assertForbidden();

            $this->actingAs($user)
                ->post(route('admin.flights.vendor-payment', $quotation), [
                    'vendor_paid_amount' => '100000.00',
                    'vendor_payment_method' => 'bank_transfer',
                ])
                ->assertForbidden();
        }

        // Sales can view the flight request page, but should NOT see Mark Customer Payment Done form
        $sales = $this->createUser(UserRole::Sales);
        $this->actingAs($sales)
            ->get(route('admin.flights.show', $quotation))
            ->assertOk()
            ->assertDontSee('Mark Customer Payment Done');
    }

    public function test_cannot_mark_payment_done_before_vendor_approves_quotation(): void
    {
        $admin = $this->createUser(UserRole::Admin);
        $workflow = app(FlightWorkflowService::class);
        $quotation = $workflow->estimate([
            'aviation_service_id' => $this->service->id,
            'aircraft_type_id' => $this->aircraft->aircraft_type_id,
            'trip_type' => 'one-way',
            'stops' => [
                ['location_id' => $this->pickup->id],
                ['location_id' => $this->dropoff->id],
            ],
            'departure_date' => now()->addDays(4)->toDateString(),
            'departure_time' => '11:00',
            'passengers' => 4,
            'passenger_weight_kg' => '260',
            'baggage_kg' => '20',
            'customer_name' => 'Pending Quote',
            'email' => 'pending@client.test',
            'mobile' => '9810012346',
        ]);
        $workflow->submit($quotation);

        $this->actingAs($admin)
            ->post(route('admin.flights.mark-payment-done', $quotation), [
                'payment_method' => 'bank_transfer',
            ])
            ->assertSessionHasErrors('status');
    }

    public function test_admin_marks_payment_done_pays_vendor_sends_vendor_confirmation_and_resends_customer_pdf_invoice_for_jsr_aviation_private_limited(): void
    {
        $admin = $this->createUser(UserRole::Admin);
        $quotation = $this->createVendorApprovedQuotation();
        $this->assertSame(FlightStatus::CustomerApprovalPending, $quotation->status);

        // Admin sees Mark Customer Payment Done card
        $this->actingAs($admin)
            ->get(route('admin.flights.show', $quotation))
            ->assertOk()
            ->assertSee('Mark Customer Payment Done')
            ->assertDontSee('Payment to Vendor (Operator Payout)');

        Mail::fake();

        // Step 1 & 2: Admin marks customer payment done
        $this->actingAs($admin)
            ->post(route('admin.flights.mark-payment-done', $quotation), [
                'payment_method' => 'bank_transfer',
                'payment_reference' => 'UTR-CUST-998877',
                'payment_notes' => 'NEFT verified in JSR bank account.',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $quotation->refresh();
        $this->assertTrue($quotation->isPaid());
        $this->assertSame(FlightStatus::OperationalConfirmationPending, $quotation->status);
        $this->assertSame('UTR-CUST-998877', $quotation->payment_reference);
        $this->assertSame('bank_transfer', $quotation->payment_method);
        $this->assertSame($admin->id, $quotation->marked_paid_by_user_id);
        $this->assertNotNull($quotation->booking_number);
        $this->assertNotNull($quotation->invoice_number);
        $this->assertSame('JSR AVIATION PRIVATE LIMITED', $quotation->company_snapshot['company_name']);
        $this->assertFalse($quotation->isVendorPaid());

        // Customer gets initial payment confirmation mail; vendor booking confirmation is NOT sent yet
        Mail::assertSent(FlightDeliveryMail::class, 1);
        Mail::assertSent(FlightDeliveryMail::class, fn (FlightDeliveryMail $mail): bool => $mail->recipientEmail === 'vikram@client.test' && $mail->pdfData === null);
        Mail::assertNotSent(FlightDeliveryMail::class, fn (FlightDeliveryMail $mail): bool => $mail->recipientEmail === 'ops@himalayarotors.test');

        // Step 3: Admin now sees the Payment to Vendor option with default calculated payout (300000 - 25000 = 275000)
        $this->actingAs($admin)
            ->get(route('admin.flights.show', $quotation))
            ->assertOk()
            ->assertSee('Payment to Vendor (Operator Payout)')
            ->assertSee('275000.00');

        // Record all sent mailables in order for Step 3 & Step 4
        Mail::fake();

        $this->actingAs($admin)
            ->post(route('admin.flights.vendor-payment', $quotation), [
                'vendor_paid_amount' => '275000.00',
                'vendor_payment_method' => 'bank_transfer',
                'vendor_payment_reference' => 'UTR-VEND-445566',
                'vendor_payment_notes' => 'Transferred net payout to operator.',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $quotation->refresh();
        $this->assertTrue($quotation->isVendorPaid());
        $this->assertSame('275000.00', $quotation->vendor_paid_amount);
        $this->assertSame('bank_transfer', $quotation->vendor_payment_method);
        $this->assertSame('UTR-VEND-445566', $quotation->vendor_payment_reference);
        $this->assertSame($admin->id, $quotation->vendor_paid_by_user_id);
        $this->assertNotNull($quotation->vendor_paid_at);

        // Verify order & content of Step 3 (vendor confirmation mail) and Step 4 (customer mail again with PDF invoice)
        $sentMails = Mail::sent(FlightDeliveryMail::class);
        $this->assertCount(2, $sentMails);

        $vendorMail = $sentMails->get(0);
        $customerInvoiceMail = $sentMails->get(1);

        $this->assertSame('ops@himalayarotors.test', $vendorMail->recipientEmail);
        $this->assertNull($vendorMail->pdfData);

        $this->assertSame('vikram@client.test', $customerInvoiceMail->recipientEmail);
        $this->assertNotNull($customerInvoiceMail->pdfData);
        $this->assertStringStartsWith('%PDF', $customerInvoiceMail->pdfData);
        $this->assertSame($quotation->invoice_number.'-invoice.pdf', $customerInvoiceMail->pdfFilename);
        $this->assertCount(1, $customerInvoiceMail->attachments());

        // Verify the flight_deliveries table recorded the invoice attachment flag
        $this->assertDatabaseHas('flight_deliveries', [
            'jsr_booking_id' => $quotation->id,
            'recipient' => 'vikram@client.test',
            'attach_invoice' => 1,
        ]);

        // Verify the rendered invoice view contains JSR AVIATION PRIVATE LIMITED and booking details
        $invoiceHtml = view('public.flights.document', [
            'quotation' => $quotation->load('stops', 'approvedRevision.aircraft.type', 'approvedRevision.assignment.operator', 'payment', 'service'),
            'kind' => 'invoice',
        ])->render();
        $this->assertStringContainsString('JSR AVIATION PRIVATE LIMITED', $invoiceHtml);
        $this->assertStringContainsString($quotation->invoice_number, $invoiceHtml);
        $this->assertStringContainsString($quotation->booking_number, $invoiceHtml);

        // Admin can download the PDF invoice directly
        $this->actingAs($admin)
            ->get(route('admin.flights.invoice', $quotation))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // Duplicate vendor payment is rejected
        $this->actingAs($admin)
            ->post(route('admin.flights.vendor-payment', $quotation), [
                'vendor_paid_amount' => '275000.00',
                'vendor_payment_method' => 'bank_transfer',
            ])
            ->assertSessionHasErrors('vendor_payment');
    }

    public function test_super_admin_can_also_mark_payment_done_and_pay_vendor(): void
    {
        $superAdmin = $this->createUser(UserRole::SuperAdmin);
        $quotation = $this->createVendorApprovedQuotation();

        Mail::fake();

        $this->actingAs($superAdmin)
            ->post(route('admin.flights.mark-payment-done', $quotation), [
                'payment_method' => 'upi',
                'payment_reference' => 'UPI-SA-100',
            ])
            ->assertRedirect();

        $quotation->refresh();
        $this->assertTrue($quotation->isPaid());
        $this->assertSame($superAdmin->id, $quotation->marked_paid_by_user_id);

        $this->actingAs($superAdmin)
            ->post(route('admin.flights.vendor-payment', $quotation), [
                'vendor_paid_amount' => '275000.00',
                'vendor_payment_method' => 'upi',
                'vendor_payment_reference' => 'UPI-VEND-200',
            ])
            ->assertRedirect();

        $quotation->refresh();
        $this->assertTrue($quotation->isVendorPaid());
        $this->assertSame($superAdmin->id, $quotation->vendor_paid_by_user_id);

        Mail::assertSent(FlightDeliveryMail::class, fn (FlightDeliveryMail $mail): bool => $mail->recipientEmail === 'ops@himalayarotors.test');
        Mail::assertSent(FlightDeliveryMail::class, fn (FlightDeliveryMail $mail): bool => $mail->recipientEmail === 'vikram@client.test' && $mail->pdfData !== null);
    }
}
