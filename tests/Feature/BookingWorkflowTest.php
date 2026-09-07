<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\CharterRequest;
use App\Models\CustomerQuoteOption;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BookingWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_payment_waits_for_operator_confirmation_before_confirming_booking(): void
    {
        $user = User::factory()->create();
        $charterRequest = CharterRequest::factory()->create();
        $now = now();
        $operatorId = DB::table('operators')->insertGetId(['operator_number' => 'OP-001', 'company_name' => 'Sky Rotor', 'contact_person' => 'Ops Desk', 'phone' => '9999999999', 'email' => 'ops@example.com', 'country' => 'India', 'status' => 'verified', 'created_at' => $now, 'updated_at' => $now]);
        $typeId = DB::table('aircraft_types')->insertGetId(['name' => 'Twin Engine', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now]);
        $aircraftId = DB::table('aircraft')->insertGetId(['operator_id' => $operatorId, 'aircraft_type_id' => $typeId, 'registration_number' => 'VT-TST', 'passenger_capacity' => 6, 'crew_capacity' => 1, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now]);
        $operatorQuoteId = DB::table('operator_quotes')->insertGetId(['quote_reference' => 'OQ-001', 'charter_request_id' => $charterRequest->id, 'operator_id' => $operatorId, 'aircraft_id' => $aircraftId, 'total_operator_cost' => 800000, 'currency' => 'INR', 'recorded_by_user_id' => $user->id, 'created_at' => $now, 'updated_at' => $now]);
        $customerQuoteId = DB::table('customer_quotes')->insertGetId(['quote_number' => 'HQ-001', 'charter_request_id' => $charterRequest->id, 'revision_number' => 1, 'status' => 'accepted', 'valid_until' => $now->addDay(), 'accepted_at' => $now, 'created_by_user_id' => $user->id, 'created_at' => $now, 'updated_at' => $now]);
        $optionId = DB::table('customer_quote_options')->insertGetId(['customer_quote_id' => $customerQuoteId, 'operator_quote_id' => $operatorQuoteId, 'title' => 'Twin Engine Option', 'operator_cost' => 800000, 'brokerage_amount' => 200000, 'service_fee' => 0, 'tax_amount' => 0, 'total_amount' => 1000000, 'currency' => 'INR', 'is_selected' => true, 'created_at' => $now, 'updated_at' => $now]);

        $service = app(BookingService::class);
        $booking = $service->createFromAcceptedOption(CustomerQuoteOption::findOrFail($optionId));
        $this->assertSame(BookingStatus::AwaitingPayment, $booking->status);

        $service->recordPayment($booking, ['amount' => 1000000, 'method' => 'bank-transfer', 'transaction_id' => 'BANK-001'], $user);
        $booking->refresh();
        $this->assertSame(BookingStatus::AwaitingOperatorConfirmation, $booking->status);
        $this->assertNull($booking->operator_confirmed_at);

        $service->confirmOperator($booking, $user, 'Confirmed by operator desk');
        $this->assertSame(BookingStatus::Confirmed, $booking->fresh()->status);
        $this->assertNotNull($booking->fresh()->operator_confirmed_at);
    }
}
