<?php

namespace App\Services;

use App\Enums\BookingMailEvent;
use App\Enums\BookingType;
use App\Enums\CustomerType;
use App\Enums\FlightStatus;
use App\Enums\UserRole;
use App\Models\Aircraft;
use App\Models\Customer;
use App\Models\FlightAssignment;
use App\Models\FlightRevision;
use App\Models\JsrBooking;
use App\Models\Operator;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class FlightWorkflowService
{
    public function __construct(private readonly FlightEstimateService $estimates, private readonly ReferenceNumberService $references, private readonly FlightDeliveryService $deliveries) {}

    /** @param array<string,mixed> $data */
    public function estimate(array $data, ?int $userId = null): JsrBooking
    {
        return DB::transaction(function () use ($data, $userId): JsrBooking {
            if (! $userId) {
                $user = User::query()->where('email', $data['email'])->first();
                if (! $user) {
                    $user = User::query()->create([
                        'name' => $data['customer_name'],
                        'email' => $data['email'],
                        'password' => bcrypt(Str::random(24)),
                    ]);
                    if (class_exists(Role::class)) {
                        Role::findOrCreate(UserRole::Customer->value, 'web');
                    }
                    $user->assignRole(UserRole::Customer->value);
                }
                $userId = $user->id;

                $customer = Customer::query()->where('email', $data['email'])->first();
                if (! $customer) {
                    Customer::query()->create([
                        'user_id' => $user->id,
                        'customer_type' => CustomerType::Individual,
                        'first_name' => $data['customer_name'],
                        'email' => $data['email'],
                        'phone' => $data['mobile'],
                    ]);
                } elseif (! $customer->user_id) {
                    $customer->update(['user_id' => $user->id]);
                }
            }

            $quotation = new JsrBooking;
            $quotation->fill(collect($data)->only(['aviation_service_id', 'aircraft_type_id', 'customer_name', 'email', 'mobile', 'trip_type', 'passengers', 'passenger_weight_kg', 'baggage_kg'])->all());
            $quotation->fill(['booking_type' => BookingType::Quotation, 'reference' => $this->references->next('FQ'), 'user_id' => $userId, 'departure_at' => $data['departure_date'].' '.$data['departure_time'], 'return_at' => $data['trip_type'] === 'round-trip' ? $data['return_at'] : null, 'currency' => 'INR', 'status' => FlightStatus::Draft]);
            $quotation->setStops($this->estimates->resolveStops($data['stops']));
            if ($quotation->departure_at->isPast() || ($quotation->return_at && $quotation->return_at->lte($quotation->departure_at))) {
                throw ValidationException::withMessages(['departure_time' => 'Choose a future departure and a later return time.']);
            }
            $best = $this->estimates->cheapestOfType($quotation, (int) $data['aircraft_type_id']);
            if ($best === null) {
                throw ValidationException::withMessages(['aircraft_type_id' => 'No helicopter of this type can fly this journey. Choose another helicopter type.']);
            }
            $price = $best['price'];
            $quotation->fill(['aircraft_id' => $best['aircraft']->id, 'operator_id' => $best['aircraft']->operator_id, 'permission_required' => $price['attributes']['permission_required'], 'flight_hours' => round((float) $price['attributes']['billable_hours'], 2), 'hourly_rate' => $price['attributes']['hourly_price'], 'total_amount' => $price['attributes']['total']]);
            $quotation->save();
            $this->revision($quotation, $price['attributes'], $price['charges']);
            $this->transition($quotation, FlightStatus::EstimateGenerated, 'customer', 'Initial air-distance estimate generated');

            return $quotation;
        });
    }

    /** @param array<string,mixed> $attributes
     * @param array<string,string> $charges */
    private function revision(JsrBooking $quotation, array $attributes, array $charges): FlightRevision
    {
        $number = (int) $quotation->revisions()->max('number') + 1;
        $revision = $quotation->revisions()->create([...$attributes, 'number' => $number, 'kind' => $number === 1 ? 'estimate' : 'operator']);
        foreach ($charges as $code => $amount) {
            DB::table('flight_charges')->insert(['flight_revision_id' => $revision->id, 'code' => $code, 'label' => FlightEstimateService::CHARGES[$code], 'amount' => FlightMoney::decimal(FlightMoney::minor($amount))]);
        }

        return $revision;
    }

    public function submit(JsrBooking $quotation): void
    {
        DB::transaction(function () use ($quotation): void {
            $quotation = JsrBooking::query()->lockForUpdate()->findOrFail($quotation->id);
            if ($quotation->status === FlightStatus::OperatorApprovalPending) {
                return;
            }
            $this->requireStatus($quotation, [FlightStatus::EstimateGenerated]);
            if ($quotation->departure_at->isPast()) {
                throw ValidationException::withMessages(['departure_date' => 'Please create a new estimate for a future departure.']);
            }
            $quotation->update(['submitted_at' => now()]);
            $this->transition($quotation, FlightStatus::OperatorApprovalPending, 'customer', 'Customer requested operator approval');
            $aircraft = $this->estimates->catalog()->where('aircraft_type_id', $quotation->aircraft_type_id)->with('operator')->get();
            foreach ($aircraft as $candidate) {
                try {
                    $this->estimates->assertEligible($candidate, $quotation);
                } catch (ValidationException) {
                    continue;
                }
                if ($candidate->operator->hasPortalAccount()) {
                    $this->assign($quotation, $candidate->operator);
                }
            }
            $this->deliveries->administrators($quotation, 'Operator approval requested', $quotation->assignments()->exists() ? 'Eligible operators have been assigned.' : 'No eligible operator with a portal account matched. Assign an operator from administration.', 'submitted');
            $this->deliveries->customer($quotation, 'Operator approval pending', 'Your estimate has been submitted. No payment is due until an operator approves a final quotation.', 'submitted', BookingMailEvent::CustomerConfirmation);
        }, 3);
    }

    public function assign(JsrBooking $quotation, Operator $operator): FlightAssignment
    {
        return DB::transaction(function () use ($quotation, $operator): FlightAssignment {
            $quotation = JsrBooking::query()->lockForUpdate()->findOrFail($quotation->id);
            $this->requireStatus($quotation, [FlightStatus::OperatorApprovalPending, FlightStatus::OperatorRejected]);
            if ($operator->status->value !== 'verified' || ! $operator->hasPortalAccount()) {
                throw ValidationException::withMessages(['operator_id' => 'Choose a verified operator with an assigned portal account.']);
            }
            $eligible = false;
            foreach ($this->estimates->catalog()->where('operator_id', $operator->id)->where('aircraft_type_id', $quotation->aircraft_type_id)->get() as $aircraft) {
                try {
                    $this->estimates->assertEligible($aircraft, $quotation);
                    $eligible = true;
                    break;
                } catch (ValidationException) {
                    continue;
                }
            }
            if (! $eligible) {
                throw ValidationException::withMessages(['operator_id' => 'This operator has no eligible aircraft for this request.']);
            }
            $assignment = $quotation->assignments()->firstOrCreate(['operator_id' => $operator->id], ['expires_at' => $quotation->departure_at->copy()->min(now()->addDays(7)), 'status' => 'pending']);
            if ($assignment->wasRecentlyCreated || $assignment->status === 'rejected' || $assignment->expires_at->isPast()) {
                $assignment->update(['status' => 'pending', 'expires_at' => $quotation->departure_at->copy()->min(now()->addDays(7))]);
                $this->deliveries->operator($quotation, $assignment, 'Review helicopter request '.$quotation->reference, 'Review availability, prices and landing permissions before approving.', 'assignment-'.$assignment->id.'-'.now()->format('Uu'), BookingMailEvent::BookingRequestOperator);
                $this->audit($quotation, 'operator-assigned', 'admin', 'Operator '.$operator->id);
            }
            if ($quotation->status === FlightStatus::OperatorRejected) {
                $this->transition($quotation, FlightStatus::OperatorApprovalPending, 'admin', 'Request assigned to an eligible operator');
            }

            return $assignment;
        }, 3);
    }

    /**
     * Allow Admin, Super Admin, or Sales to accept/update a quotation on behalf of an operator
     * (e.g., when the operator replies via email instead of updating the portal).
     *
     * @param  array<string,mixed>  $data
     */
    public function reviewOnBehalf(JsrBooking $quotation, Operator $operator, array $data, string $actorRole): FlightRevision
    {
        $assignment = DB::transaction(function () use ($quotation, $operator): FlightAssignment {
            $quotation = JsrBooking::query()->lockForUpdate()->findOrFail($quotation->id);
            $this->requireStatus($quotation, [FlightStatus::OperatorApprovalPending, FlightStatus::OperatorRejected, FlightStatus::CustomerApprovalPending]);

            $assignment = $quotation->assignments()->firstOrCreate(
                ['operator_id' => $operator->id],
                ['expires_at' => $quotation->departure_at->copy()->min(now()->addDays(7)), 'status' => 'pending']
            );

            if ($assignment->expires_at->isPast() || $assignment->status === 'rejected') {
                $assignment->update([
                    'status' => 'pending',
                    'expires_at' => $quotation->departure_at->copy()->min(now()->addDays(7)),
                ]);
            }

            if ($quotation->status === FlightStatus::OperatorRejected) {
                $this->transition($quotation, FlightStatus::OperatorApprovalPending, 'admin', 'Reopened for on-behalf operator quotation');
            }

            return $assignment;
        }, 3);

        $revision = $this->review($assignment, [...$data, 'decision' => 'approve'], $actorRole);
        abort_unless($revision instanceof FlightRevision, 422, 'Unable to record operator quotation.');

        return $revision;
    }

    /** @param array<string,mixed> $data */
    public function review(FlightAssignment $assignment, array $data, string $actorRole = 'operator'): ?FlightRevision
    {
        return DB::transaction(function () use ($assignment, $data, $actorRole): ?FlightRevision {
            $quotation = JsrBooking::query()->lockForUpdate()->findOrFail($assignment->jsr_booking_id);
            $assignment = FlightAssignment::query()->lockForUpdate()->findOrFail($assignment->id);
            $this->requireStatus($quotation, [FlightStatus::OperatorApprovalPending, FlightStatus::CustomerApprovalPending]);
            if ($assignment->expires_at->isPast() || ! in_array($assignment->status, ['pending', 'approved'], true) || ($quotation->approved_revision_id && $quotation->approvedRevision->flight_assignment_id !== $assignment->id)) {
                throw ValidationException::withMessages(['quotation' => 'This assignment is expired or no longer open for review.']);
            }
            if ($data['decision'] === 'reject') {
                if ($assignment->status !== 'pending') {
                    throw ValidationException::withMessages(['decision' => 'An approved offer must be cancelled by administration.']);
                }
                $assignment->update(['status' => 'rejected', 'rejection_reason' => $data['notes']]);
                $this->audit($quotation, 'operator-rejected', $actorRole, $data['notes']);
                if (! $quotation->assignments()->where('status', 'pending')->exists()) {
                    $this->transition($quotation, FlightStatus::OperatorRejected, $actorRole, $data['notes']);
                }
                $this->deliveries->administrators($quotation, 'Operator rejected '.$quotation->reference, $data['notes'], 'rejection-'.$assignment->id);

                return null;
            }
            $aircraftQuery = Aircraft::query()->where('operator_id', $assignment->operator_id);
            if ($actorRole === 'operator') {
                $aircraftQuery->where('aircraft_type_id', $quotation->aircraft_type_id);
            }
            $aircraft = $aircraftQuery->findOrFail($data['aircraft_id']);
            $price = $this->estimates->calculate($quotation, $aircraft);
            $hours = (float) $data['flight_hours'];
            $billable = max($hours, (float) $aircraft->minimum_hours);
            $charges = [];
            foreach (FlightEstimateService::CHARGES as $code => $label) {
                $charges[$code] = (string) ($data['charges'][$code] ?? '0.00');
            }
            $charges['flying'] = FlightMoney::multiply((string) $data['hourly_price'], $billable);
            $total = array_sum(array_map(FlightMoney::minor(...), $charges));
            if ($total <= 0) {
                throw ValidationException::withMessages(['charges' => 'A final quotation must have a positive payable total.']);
            }
            $revision = $this->revision($quotation, [...$price['attributes'], 'flight_assignment_id' => $assignment->id, 'hourly_price' => $data['hourly_price'], 'flight_hours' => $hours, 'billable_hours' => $billable, 'ferry_hours' => $data['ferry_hours'], 'total' => FlightMoney::decimal($total), 'permission_cost_unknown' => false, 'availability_confirmed' => true, 'valid_until' => $data['valid_until'], 'notes' => $data['notes'] ?? null], $charges);
            $quotation->update(['approved_revision_id' => $revision->id, 'aircraft_id' => $aircraft->id, 'operator_id' => $assignment->operator_id, 'total_amount' => $revision->total, 'hourly_rate' => $revision->hourly_price, 'flight_hours' => round($billable, 2)]);
            $assignment->update(['status' => 'approved']);
            $quotation->assignments()->where('id', '!=', $assignment->id)->where('status', 'pending')->update(['status' => 'closed']);
            $reason = $actorRole === 'operator'
                ? 'Final quotation revision '.$revision->number.' approved; availability confirmed'
                : 'Final quotation revision '.$revision->number.' approved by '.$actorRole.' on behalf of operator';
            $this->transition($quotation, FlightStatus::OperatorApproved, $actorRole, $reason);
            $this->transition($quotation, FlightStatus::CustomerApprovalPending, 'system', 'Approved quotation awaiting customer decision');
            $this->deliveries->customer($quotation, 'Your approved helicopter quotation', 'Review the price changes and validity deadline. Your booking is not confirmed until payment succeeds and the operator receives and confirms the final booking request.', 'revision-'.$revision->id, BookingMailEvent::QuotationApprovedContinue);

            return $revision;
        }, 3);
    }

    public function rejectCustomer(JsrBooking $quotation, int $revisionId, string $reason): void
    {
        DB::transaction(function () use ($quotation, $revisionId, $reason): void {
            $quotation = JsrBooking::query()->lockForUpdate()->findOrFail($quotation->id);
            $this->requireStatus($quotation, [FlightStatus::CustomerApprovalPending]);
            if ($quotation->approved_revision_id !== $revisionId) {
                throw ValidationException::withMessages(['revision_id' => 'Please review the latest quotation.']);
            }
            $this->transition($quotation, FlightStatus::CustomerRejected, 'customer', $reason);
            $this->deliveries->administrators($quotation, 'Customer rejected quotation', $reason, 'customer-rejected');
        });
    }

    /** @param array<string,mixed> $instructions */
    public function confirm(FlightAssignment $assignment, array $instructions): void
    {
        DB::transaction(function () use ($assignment, $instructions): void {
            $quotation = JsrBooking::query()->lockForUpdate()->findOrFail($assignment->jsr_booking_id);
            $this->requireStatus($quotation, [FlightStatus::OperationalConfirmationPending]);
            $revision = $quotation->approvedRevision;
            if ($revision->flight_assignment_id !== $assignment->id || ! $quotation->payment?->paid_at) {
                throw ValidationException::withMessages(['booking' => 'Only the approved operator can confirm a fully paid booking.']);
            }
            $aircraft = Aircraft::query()->lockForUpdate()->findOrFail($revision->aircraft_id);
            $this->estimates->assertEligible($aircraft, $quotation);
            if ($revision->permission_required && empty($instructions['permissions_approved'])) {
                throw ValidationException::withMessages(['permissions_approved' => 'Site inspection and relevant authority permissions must be approved before confirmation.']);
            }
            $start = $quotation->departure_at->copy()->subMinutes((int) ceil((float) $revision->ferry_hours * 60));
            $end = ($quotation->return_at ?? $quotation->departure_at)->copy()->addMinutes((int) ceil(((float) $revision->flight_hours + (float) $revision->ferry_hours) * 60));
            $conflicts = JsrBooking::query()->whereKeyNot($quotation->id)->where('status', FlightStatus::BookingConfirmed->value)->whereHas('approvedRevision', fn ($query) => $query->where('aircraft_id', $aircraft->id))->get();
            foreach ($conflicts as $other) {
                $otherStart = Carbon::parse($other->instructions['reserved_from']);
                $otherEnd = Carbon::parse($other->instructions['reserved_until']);
                if ($start->lt($otherEnd) && $end->gt($otherStart)) {
                    throw ValidationException::withMessages(['booking' => 'This aircraft already has an overlapping confirmed booking.']);
                }
            }
            $quotation->update(['instructions' => [...$instructions, 'reserved_from' => $start->toIso8601String(), 'reserved_until' => $end->toIso8601String()], 'confirmed_at' => now()]);
            $this->transition($quotation, FlightStatus::BookingConfirmed, 'operator', 'Operator confirmed operational feasibility and final instructions');
            $this->deliveries->customer($quotation, 'Helicopter booking confirmed', 'Your invoice, booking details, policies and reporting instructions are available in your secure booking package.', 'confirmed', BookingMailEvent::PaymentConfirmedFinal);
            $this->deliveries->administrators($quotation, 'Booking confirmed', $quotation->booking_number, 'confirmed');
        }, 3);
    }

    public function cancel(JsrBooking $quotation, string $reason): void
    {
        DB::transaction(function () use ($quotation, $reason): void {
            $quotation = JsrBooking::query()->lockForUpdate()->findOrFail($quotation->id);
            $this->requireStatus($quotation, [FlightStatus::EstimateGenerated, FlightStatus::OperatorApprovalPending, FlightStatus::OperatorRejected, FlightStatus::CustomerApprovalPending, FlightStatus::CustomerRejected, FlightStatus::OperationalConfirmationPending, FlightStatus::BookingConfirmed]);
            $this->transition($quotation, FlightStatus::BookingCancelled, 'admin', $reason);
            $quotation->assignments()->where('status', 'pending')->update(['status' => 'closed']);
            $this->deliveries->customer($quotation, 'Booking request cancelled', $reason.' Any refund is tracked separately and is not yet confirmed.', 'cancelled');
            if ($quotation->approvedRevision?->assignment) {
                $this->deliveries->operator($quotation, $quotation->approvedRevision->assignment, 'Booking request cancelled', $reason, 'cancelled');
            }
        }, 3);
    }

    /** @param list<FlightStatus> $statuses */
    public function requireStatus(JsrBooking $quotation, array $statuses): void
    {
        if (! in_array($quotation->status, $statuses, true)) {
            throw ValidationException::withMessages(['status' => 'This action is not available while the request is '.$quotation->status->value.'.']);
        }
    }

    public function transition(JsrBooking $quotation, FlightStatus $status, string $role, string $reason): void
    {
        $allowed = [
            'DRAFT' => ['ESTIMATE_GENERATED'],
            'ESTIMATE_GENERATED' => ['OPERATOR_APPROVAL_PENDING', 'BOOKING_CANCELLED'],
            'OPERATOR_APPROVAL_PENDING' => ['OPERATOR_APPROVED', 'OPERATOR_REJECTED', 'BOOKING_CANCELLED'],
            'OPERATOR_REJECTED' => ['OPERATOR_APPROVAL_PENDING', 'BOOKING_CANCELLED'],
            'OPERATOR_APPROVED' => ['CUSTOMER_APPROVAL_PENDING'],
            'CUSTOMER_APPROVAL_PENDING' => ['OPERATOR_APPROVED', 'CUSTOMER_ACCEPTED', 'CUSTOMER_REJECTED', 'BOOKING_CANCELLED'],
            'CUSTOMER_ACCEPTED' => ['PAYMENT_PENDING'],
            'CUSTOMER_REJECTED' => ['BOOKING_CANCELLED'],
            'PAYMENT_PENDING' => ['PAYMENT_SUCCESSFUL', 'PAYMENT_FAILED'],
            'PAYMENT_FAILED' => ['PAYMENT_PENDING', 'PAYMENT_SUCCESSFUL'],
            'PAYMENT_SUCCESSFUL' => ['BOOKING_REQUEST_SENT'],
            'BOOKING_REQUEST_SENT' => ['OPERATIONAL_CONFIRMATION_PENDING'],
            'OPERATIONAL_CONFIRMATION_PENDING' => ['BOOKING_CONFIRMED', 'BOOKING_CANCELLED'],
            'BOOKING_CONFIRMED' => ['BOOKING_CANCELLED'],
            'BOOKING_CANCELLED' => ['REFUND_PENDING'],
            'REFUND_PENDING' => ['PAYMENT_REFUNDED'],
        ];
        if (! in_array($status->value, $allowed[$quotation->status->value] ?? [], true)) {
            throw ValidationException::withMessages(['status' => 'This workflow transition is not allowed.']);
        }
        $previous = $quotation->status->value;
        $quotation->update(['status' => $status]);
        $this->audit($quotation, 'status-changed', $role, $reason, $previous, $status->value);
    }

    public function audit(?JsrBooking $quotation, string $action, string $role, ?string $reason = null, ?string $from = null, ?string $to = null): void
    {
        DB::table('flight_events')->insert(['jsr_booking_id' => $quotation?->id, 'user_id' => in_array($role, ['system', 'gateway'], true) ? null : auth()->id(), 'role' => $role, 'action' => $action, 'reason' => $reason, 'from_status' => $from, 'to_status' => $to, 'created_at' => now()]);
    }
}
