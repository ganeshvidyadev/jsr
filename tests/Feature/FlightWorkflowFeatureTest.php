<?php

namespace Tests\Feature;

use App\Enums\FlightStatus;
use App\Enums\UserRole;
use App\Models\Aircraft;
use App\Models\AviationService;
use App\Models\JsrBooking;
use App\Models\Location;
use App\Models\Operator;
use App\Models\User;
use App\Services\FlightDeliveryService;
use App\Services\FlightEstimateService;
use App\Services\FlightMoney;
use App\Services\FlightPaymentService;
use App\Services\FlightWorkflowService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\MailManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class FlightWorkflowFeatureTest extends TestCase
{
    use RefreshDatabase;

    private Aircraft $aircraft;

    private AviationService $service;

    private Location $pickup;

    private Location $dropoff;

    private User $operatorUser;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->startOfDay()->addHours(8));
        $this->seed(RolePermissionSeeder::class);
        $this->operatorUser = User::factory()->create();
        $this->operatorUser->assignRole(UserRole::Operator->value);
        $this->admin = User::factory()->create();
        $this->admin->assignRole(UserRole::Admin->value);
        $operator = Operator::factory()->create(['status' => 'verified']);
        $operator->forceFill(['user_id' => $this->operatorUser->id])->save();
        $this->pickup = Location::factory()->create(['name' => 'Origin Airport', 'latitude' => 0, 'longitude' => 0, 'location_type' => 'airport']);
        $this->dropoff = Location::factory()->create(['name' => 'Destination Airport', 'latitude' => 0, 'longitude' => 1, 'location_type' => 'airport']);
        $this->service = AviationService::factory()->create(['name' => 'Point-to-point charter']);
        $this->aircraft = Aircraft::factory()->create(['operator_id' => $operator->id, 'hourly_price' => '100000.00', 'minimum_hours' => '2.00', 'cruise_speed_kmh' => 200, 'maximum_passenger_weight_kg' => 500, 'maximum_baggage_kg' => 50, 'base_location_id' => $this->pickup->id]);
        $this->aircraft->services()->attach($this->service);
        foreach (['company_name' => 'Test Brokerage', 'company_address' => 'Delhi', 'contact_email' => 'desk@example.com', 'contact_phone' => '9999999999', 'privacy_url' => 'https://example.com/privacy', 'terms_url' => 'https://example.com/terms', 'cancellation_url' => 'https://example.com/refunds', 'weather_url' => 'https://example.com/weather', 'permission_url' => 'https://example.com/permissions'] as $key => $value) {
            DB::table('flight_settings')->insert(['key' => $key, 'value' => $value]);
        }
        config(['services.razorpay.key_id' => 'rzp_test_key', 'services.razorpay.key_secret' => 'secret', 'services.razorpay.webhook_secret' => 'webhook-secret']);
        Http::preventStrayRequests();
        Http::fake(['https://api.razorpay.com/v1/orders' => fn ($request) => Http::response(['id' => 'order_test123', 'amount' => $request['amount'], 'currency' => $request['currency'], 'receipt' => $request['receipt']])]);
    }

    /** @return array<string,mixed> */
    private function journey(array $overrides = []): array
    {
        return [...['aviation_service_id' => $this->service->id, 'aircraft_type_id' => $this->aircraft->aircraft_type_id, 'trip_type' => 'one-way', 'stops' => [['location_id' => $this->pickup->id], ['location_id' => $this->dropoff->id]], 'departure_date' => now()->addDays(3)->toDateString(), 'departure_time' => '12:00', 'passengers' => 4, 'passenger_weight_kg' => '280', 'baggage_kg' => '20', 'customer_name' => 'Test Customer', 'email' => 'customer@example.com', 'mobile' => '9999999999'], ...$overrides];
    }

    private function estimate(array $overrides = []): JsrBooking
    {
        return app(FlightWorkflowService::class)->estimate($this->journey($overrides));
    }

    private function submitted(): JsrBooking
    {
        $quotation = $this->estimate();
        app(FlightWorkflowService::class)->submit($quotation);

        return $quotation->refresh();
    }

    /** @return array<string,mixed> */
    private function approval(array $overrides = []): array
    {
        return [...['decision' => 'approve', 'aircraft_id' => $this->aircraft->id, 'hourly_price' => '110000.00', 'flight_hours' => 1, 'ferry_hours' => 0.5, 'availability_confirmed' => true, 'valid_until' => now()->addDay()->format('Y-m-d H:i:s'), 'notes' => 'Available subject to final operational checks.', 'charges' => ['positioning' => '50000.00', 'landing' => '1000.00', 'tax' => '0.00']], ...$overrides];
    }

    private function approved(): JsrBooking
    {
        $quotation = $this->submitted();
        app(FlightWorkflowService::class)->review($quotation->assignments()->firstOrFail(), $this->approval());

        return $quotation->refresh();
    }

    private function payable(): JsrBooking
    {
        $quotation = $this->approved();
        app(FlightPaymentService::class)->accept($quotation, $quotation->approved_revision_id);

        return $quotation->refresh();
    }

    /** @return array<string,mixed> */
    private function captured(JsrBooking $quotation, array $overrides = []): array
    {
        return ['event' => 'payment.captured', 'payload' => ['payment' => ['entity' => [...['id' => 'pay_test123', 'order_id' => $quotation->payment->gateway_order_id, 'amount' => FlightMoney::minor($quotation->payment->amount), 'currency' => 'INR', 'status' => 'captured', 'captured' => true, 'created_at' => now()->timestamp], ...$overrides]]]];
    }

    private function webhook(array $event, string $id = 'evt_1', ?string $signature = null): TestResponse
    {
        $body = json_encode($event, JSON_THROW_ON_ERROR);

        return $this->call('POST', route('flights.webhook'), [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json', 'HTTP_X_RAZORPAY_SIGNATURE' => $signature ?? hash_hmac('sha256', $body, 'webhook-secret'), 'HTTP_X_RAZORPAY_EVENT_ID' => $id], $body);
    }

    /** @return array<string,mixed> */
    private function instructions(): array
    {
        return ['reporting_at' => now()->addDays(3)->setTime(11, 0)->format('Y-m-d H:i:s'), 'pickup_address' => 'Origin airport gate 1', 'dropoff_address' => 'Destination airport gate 2', 'pickup_latitude' => 0, 'pickup_longitude' => 0, 'dropoff_latitude' => 0, 'dropoff_longitude' => 1, 'pickup_contact' => 'Departure Desk', 'pickup_phone' => '9999999999', 'dropoff_contact' => 'Arrival Desk', 'dropoff_phone' => '9999999998', 'identification' => 'Government issued photo ID', 'security' => 'Follow crew instructions', 'baggage_rules' => '20 kg total baggage, soft bags only', 'ground_transfer' => 'Not included', 'exit_instructions' => 'Wait for the crew before exiting'];
    }

    public function test_customer_estimate_uses_air_distance_minimum_hours_and_return_to_base_without_payment(): void
    {
        $this->get(route('flights.create'))->assertOk()->assertSee('Point-to-point charter');
        $this->post(route('flights.store'), $this->journey(['total' => '1.00', 'aircraft_id' => 999]))->assertRedirect();
        $quotation = JsrBooking::query()->firstOrFail();
        $revision = $quotation->revisions()->firstOrFail();
        $this->assertEqualsWithDelta(111.195, (float) $revision->air_distance_km, 0.001);
        $this->assertSame('2.0000', $revision->billable_hours);
        $this->assertSame('255600.00', $revision->total);
        $this->assertSame('200000.00', number_format($revision->charges()->firstWhere('code', 'flying')->amount, 2, '.', ''));
        $this->assertDatabaseCount('flight_payments', 0);
        $this->get($quotation->customerUrl())->assertOk()->assertSee('Continue for Booking')->assertSee(FlightEstimateService::DISCLAIMER)->assertDontSee('Pay securely with Razorpay');
        $this->get(route('flights.show', $quotation))->assertForbidden();
    }

    public function test_round_trip_includes_both_legs_without_duplicate_ferry_to_base(): void
    {
        $quotation = $this->estimate(['trip_type' => 'round-trip', 'return_at' => now()->addDays(4)->setTime(12, 0)->format('Y-m-d H:i:s')]);
        $revision = $quotation->revisions()->firstOrFail();
        $this->assertEqualsWithDelta(1.112, (float) $revision->flight_hours, 0.001);
        $this->assertSame('0.0000', $revision->ferry_hours);
        $this->assertSame('200000.00', $revision->total);
    }

    public function test_non_airport_permission_is_uncertain_until_configured_and_never_customer_approved(): void
    {
        $this->dropoff->update(['location_type' => 'temporary-landing-site']);
        $quotation = $this->estimate();
        $this->assertTrue($quotation->revisions->first()->permission_required);
        $this->get($quotation->customerUrl())->assertOk()->assertSee(FlightEstimateService::PERMISSION_EXCLUDED_NOTE);
        DB::table('flight_settings')->insert(['key' => 'permission_per_site', 'value' => '10000.00']);
        $configured = $this->estimate();
        $this->assertSame('265600.00', $configured->revisions->first()->total);
        $this->assertFalse($configured->revisions->first()->permission_cost_unknown);
    }

    public function test_capacity_weight_baggage_service_and_route_constraints_are_enforced(): void
    {
        foreach ([['passengers' => 7], ['passenger_weight_kg' => 501], ['baggage_kg' => 51], ['aviation_service_id' => AviationService::factory()->create()->id]] as $override) {
            $this->postJson(route('flights.store'), $this->journey($override))->assertUnprocessable();
        }
        $this->aircraft->operator->update(['operating_regions' => ['Unserved Region']]);
        $this->postJson(route('flights.store'), $this->journey())->assertUnprocessable();
        $this->assertDatabaseCount('jsr_booking', 0);
    }

    public function test_submitting_twice_creates_one_assignment_and_no_duplicate_deliveries(): void
    {
        $quotation = $this->estimate();
        $url = URL::temporarySignedRoute('flights.submit', now()->addHour(), ['quotation' => $quotation]);
        $this->post($url)->assertRedirect();
        $count = DB::table('flight_deliveries')->count();
        $this->post($url)->assertRedirect();
        $this->assertDatabaseCount('flight_assignments', 1);
        $this->assertSame($count, DB::table('flight_deliveries')->count());
        $this->assertSame(FlightStatus::OperatorApprovalPending, $quotation->fresh()->status);
    }

    public function test_only_assigned_operator_can_review_and_customer_cannot_pay_an_estimate(): void
    {
        $quotation = $this->submitted();
        $assignment = $quotation->assignments()->firstOrFail();
        $other = User::factory()->create();
        $other->assignRole(UserRole::Operator->value);
        $this->actingAs($other)->get($assignment->reviewUrl())->assertForbidden();
        $this->actingAs($this->operatorUser)->get($assignment->reviewUrl())->assertOk()->assertDontSee('customer@example.com');
        $this->post(URL::temporarySignedRoute('flights.accept', now()->addHour(), ['quotation' => $quotation]), ['revision_id' => $quotation->revisions()->first()->id])->assertSessionHasErrors();
        Http::assertNothingSent();
    }

    public function test_operator_revision_and_stale_acceptance_preserve_original_prices(): void
    {
        $quotation = $this->approved();
        $firstApprovedId = $quotation->approved_revision_id;
        $assignment = $quotation->assignments()->firstOrFail();
        app(FlightWorkflowService::class)->review($assignment, $this->approval(['hourly_price' => '120000.00']));
        $this->assertDatabaseCount('flight_revisions', 3);
        $this->assertSame('255600.00', $quotation->revisions()->first()->total);
        $this->post(URL::temporarySignedRoute('flights.accept', now()->addHour(), ['quotation' => $quotation]), ['revision_id' => $firstApprovedId])->assertSessionHasErrors('quotation');
        Http::assertNothingSent();
        $this->get($quotation->customerUrl())->assertOk()->assertSee('Original estimate')->assertSee('Change');
    }

    public function test_payment_confirmation_and_documents_follow_full_workflow_and_ignore_duplicates(): void
    {
        $quotation = $this->submitted();
        $assignment = $quotation->assignments()->firstOrFail();
        $this->actingAs($this->operatorUser)->post(URL::temporarySignedRoute('operator.flights.review', now()->addHour(), ['assignment' => $assignment]), $this->approval())->assertRedirect();
        $quotation->refresh();
        $accept = URL::temporarySignedRoute('flights.accept', now()->addHour(), ['quotation' => $quotation]);
        $this->post($accept, ['revision_id' => $quotation->approved_revision_id])->assertRedirect();
        $this->post($accept, ['revision_id' => $quotation->approved_revision_id])->assertRedirect();
        Http::assertSentCount(1);
        $this->assertSame(0, JsrBooking::query()->whereNotNull('booking_number')->count());
        $quotation->refresh();
        $this->get($quotation->customerUrl())->assertOk()->assertSee('Pay securely with Razorpay');
        $this->webhook($this->captured($quotation))->assertOk();
        $this->webhook($this->captured($quotation))->assertOk();
        $this->webhook($this->captured($quotation), 'evt_2')->assertOk();
        $this->assertSame(1, JsrBooking::query()->whereNotNull('booking_number')->count());
        $this->assertSame(FlightStatus::OperationalConfirmationPending, $quotation->fresh()->status);
        $this->get(URL::temporarySignedRoute('flights.document', now()->addHour(), ['quotation' => $quotation, 'kind' => 'package']))->assertStatus(409);
        $this->get(URL::temporarySignedRoute('flights.document', now()->addHour(), ['quotation' => $quotation, 'kind' => 'receipt']))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->post(URL::temporarySignedRoute('operator.flights.confirm', now()->addHour(), ['assignment' => $assignment]), $this->instructions())->assertRedirect();
        $this->assertSame(FlightStatus::BookingConfirmed, $quotation->fresh()->status);
        $this->get(URL::temporarySignedRoute('flights.document', now()->addHour(), ['quotation' => $quotation, 'kind' => 'package']))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertDatabaseHas('flight_events', ['jsr_booking_id' => $quotation->id, 'from_status' => 'PAYMENT_PENDING', 'to_status' => 'PAYMENT_SUCCESSFUL', 'role' => 'gateway', 'user_id' => null]);
    }

    public function test_invalid_webhook_signatures_amounts_currencies_and_orders_never_book(): void
    {
        $quotation = $this->payable();
        $this->webhook($this->captured($quotation), 'bad_signature', 'forged')->assertUnauthorized();
        foreach ([['amount' => 1], ['currency' => 'USD'], ['order_id' => 'order_unknown'], ['captured' => false]] as $index => $override) {
            $this->webhook($this->captured($quotation, $override), 'invalid_'.$index)->assertUnprocessable();
        }
        $this->assertSame(0, JsrBooking::query()->whereNotNull('booking_number')->count());
        $this->assertDatabaseCount('flight_webhook_events', 0);
    }

    public function test_failed_event_cannot_regress_captured_payment(): void
    {
        $quotation = $this->payable();
        $this->webhook($this->captured($quotation))->assertOk();
        $event = $this->captured($quotation, ['status' => 'failed', 'captured' => false]);
        $event['event'] = 'payment.failed';
        $this->webhook($event, 'failed_late')->assertOk();
        $this->assertSame('PAYMENT_SUCCESSFUL', $quotation->payment->fresh()->status);
        $this->assertSame(FlightStatus::OperationalConfirmationPending, $quotation->fresh()->status);
    }

    public function test_operator_rejection_and_reassignment_are_audited(): void
    {
        $quotation = $this->submitted();
        $assignment = $quotation->assignments()->first();
        app(FlightWorkflowService::class)->review($assignment, ['decision' => 'reject', 'notes' => 'Aircraft unavailable']);
        $this->assertSame(FlightStatus::OperatorRejected, $quotation->fresh()->status);
        $this->assertSame('Aircraft unavailable', $assignment->fresh()->rejection_reason);
        $this->actingAs($this->admin)->post(route('admin.flights.assign', $quotation), ['operator_id' => $assignment->operator_id])->assertRedirect();
        $this->assertSame(FlightStatus::OperatorApprovalPending, $quotation->fresh()->status);
    }

    public function test_expired_or_rejected_customer_quotation_cannot_create_order(): void
    {
        $quotation = $this->approved();
        $this->post(URL::temporarySignedRoute('flights.reject', now()->addHour(), ['quotation' => $quotation]), ['revision_id' => $quotation->approved_revision_id, 'reason' => 'Changed plans'])->assertRedirect();
        $this->post(URL::temporarySignedRoute('flights.accept', now()->addHour(), ['quotation' => $quotation]), ['revision_id' => $quotation->approved_revision_id])->assertSessionHasErrors();
        Http::assertNothingSent();
        $other = $this->approved();
        $this->travel(2)->days();
        $this->post(URL::temporarySignedRoute('flights.accept', now()->addHour(), ['quotation' => $other]), ['revision_id' => $other->approved_revision_id])->assertSessionHasErrors('quotation');
    }

    public function test_email_failure_is_retried_without_reverting_payment_or_booking(): void
    {
        $quotation = $this->payable();
        $this->webhook($this->captured($quotation))->assertOk();
        Mail::shouldReceive('send')->andThrow(new \RuntimeException('SMTP unavailable'));
        $this->assertSame(0, app(FlightDeliveryService::class)->deliverPending());
        $this->assertSame('PAYMENT_SUCCESSFUL', $quotation->payment->fresh()->status);
        $this->assertSame(1, JsrBooking::query()->whereNotNull('booking_number')->count());
        $this->assertTrue(DB::table('flight_deliveries')->where('attempts', 1)->whereNotNull('last_error')->exists());
        Mail::swap(new MailManager($this->app));
        $this->travel(5)->minutes();
        $this->assertGreaterThan(0, app(FlightDeliveryService::class)->deliverPending());
    }

    public function test_full_refund_requires_cancellation_and_verified_gateway_event(): void
    {
        $quotation = $this->payable();
        $this->webhook($this->captured($quotation))->assertOk();
        $this->actingAs($this->admin)->post(route('admin.flights.refund', $quotation), ['reason' => 'Customer request'])->assertSessionHasErrors();
        $this->post(route('admin.flights.cancel', $quotation), ['reason' => 'Customer cancellation'])->assertRedirect();
        Http::fake(['https://api.razorpay.com/v1/payments/pay_test123/refund' => fn ($request) => Http::response(['id' => 'rfnd_test123', 'payment_id' => 'pay_test123', 'amount' => $request['amount'], 'status' => 'pending'])]);
        $this->post(route('admin.flights.refund', $quotation), ['reason' => 'Full refund authorized'])->assertRedirect();
        $this->assertSame(FlightStatus::RefundPending, $quotation->fresh()->status);
        $event = ['event' => 'refund.processed', 'payload' => ['refund' => ['entity' => ['id' => 'rfnd_test123', 'payment_id' => 'pay_test123', 'amount' => FlightMoney::minor($quotation->payment->amount), 'receipt' => $quotation->payment->reference, 'status' => 'processed']]]];
        $this->webhook($event, 'refund_1')->assertOk();
        $this->webhook($event, 'refund_2')->assertOk();
        $this->assertSame(FlightStatus::PaymentRefunded, $quotation->fresh()->status);
        $this->assertSame($quotation->payment->amount, $quotation->payment->fresh()->refunded_amount);
    }

    public function test_admin_pages_and_settings_are_role_protected(): void
    {
        $this->actingAs($this->operatorUser)->get(route('admin.flights.setup'))->assertForbidden();
        $this->actingAs($this->admin)->get(route('admin.flights.setup'))->assertOk()->assertSee('Company, policies');
        $quotation = $this->approved();
        $this->get(route('admin.flights.index'))->assertOk()->assertSee($quotation->reference)->assertSee('Origin Airport → Destination Airport');
        $this->get(route('admin.flights.show', $quotation))->assertOk()->assertSee('Preserved quotation revisions');
    }

    public function test_missing_gateway_configuration_fails_closed(): void
    {
        $quotation = $this->approved();
        config(['services.razorpay.key_secret' => null]);
        $this->post(URL::temporarySignedRoute('flights.accept', now()->addHour(), ['quotation' => $quotation]), ['revision_id' => $quotation->approved_revision_id])->assertSessionHasErrors('payment');
        $this->assertDatabaseCount('flight_payments', 0);
        Http::assertNothingSent();
    }

    public function test_mail_preview_renders_each_audience_without_sending_or_changing_delivery(): void
    {
        $quotation = $this->submitted();
        Mail::fake();
        $this->actingAs($this->admin)->get(route('admin.flights.show', $quotation))
            ->assertOk()->assertSee('View mail')->assertSee('mail-preview-modal');

        foreach (DB::table('flight_deliveries')->where('jsr_booking_id', $quotation->id)->get() as $delivery) {
            $url = route('admin.flights.email-preview', ['quotation' => $quotation, 'delivery' => $delivery->id]);
            $this->get($url)->assertOk()->assertSee($delivery->subject)
                ->assertSee($delivery->message)->assertSee($quotation->reference)
                ->assertSee('Base flying charge');
            $this->assertDatabaseHas('flight_deliveries', ['id' => $delivery->id, 'attempts' => 0, 'sent_at' => null]);
        }
        Mail::assertNothingSent();
        Mail::assertNothingQueued();
    }

    public function test_mail_preview_requires_permission_and_delivery_belonging_to_request(): void
    {
        $quotation = $this->submitted();
        $deliveryId = DB::table('flight_deliveries')->where('jsr_booking_id', $quotation->id)->value('id');
        $url = route('admin.flights.email-preview', ['quotation' => $quotation, 'delivery' => $deliveryId]);
        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs($this->operatorUser)->get($url)->assertForbidden();
        $other = $this->estimate();
        $this->actingAs($this->admin)->get(route('admin.flights.email-preview', ['quotation' => $other, 'delivery' => $deliveryId]))->assertNotFound();
    }

    public function test_charter_razorpay_checkout_callback_verifies_signature_and_queues_vendor_and_customer_emails(): void
    {
        $quotation = $this->payable();
        $orderId = $quotation->payment->gateway_order_id;
        $paymentId = 'pay_cb_999';
        $signature = hash_hmac('sha256', $orderId.'|'.$paymentId, 'secret');

        Http::fake([
            'https://api.razorpay.com/v1/payments/'.$paymentId => Http::response([
                'id' => $paymentId,
                'order_id' => $orderId,
                'amount' => FlightMoney::minor($quotation->payment->amount),
                'currency' => 'INR',
                'status' => 'captured',
                'captured' => true,
            ]),
        ]);

        $this->post(URL::temporarySignedRoute('flights.verify-payment', now()->addHour(), ['quotation' => $quotation]), [
            'razorpay_order_id' => $orderId,
            'razorpay_payment_id' => $paymentId,
            'razorpay_signature' => 'invalid_sig',
        ])->assertSessionHasErrors('payment');
        $this->assertNull($quotation->payment->fresh()->paid_at);

        $this->post(URL::temporarySignedRoute('flights.verify-payment', now()->addHour(), ['quotation' => $quotation]), [
            'razorpay_order_id' => $orderId,
            'razorpay_payment_id' => $paymentId,
            'razorpay_signature' => $signature,
        ])->assertRedirect();

        $quotation->refresh();
        $this->assertSame(FlightStatus::OperationalConfirmationPending, $quotation->status);
        $this->assertNotNull($quotation->booking_number);
        $this->assertSame($paymentId, $quotation->payment->fresh()->gateway_payment_id);

        $this->assertDatabaseHas('flight_deliveries', [
            'jsr_booking_id' => $quotation->id,
            'audience' => 'operator',
            'template_key' => 'booking_payment_vendor',
        ]);
        $this->assertDatabaseHas('flight_deliveries', [
            'jsr_booking_id' => $quotation->id,
            'audience' => 'customer',
            'template_key' => 'payment_confirmed_final',
        ]);
    }
}
