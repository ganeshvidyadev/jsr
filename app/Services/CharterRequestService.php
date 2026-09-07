<?php

namespace App\Services;

use App\Enums\CharterRequestStatus;
use App\Models\CharterRequest;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CharterRequestService
{
    /**
     * Create a new class instance.
     */
    public function __construct(private readonly ReferenceNumberService $references) {}

    /** @param array<string, mixed> $data */
    public function create(array $data): CharterRequest
    {
        return DB::transaction(function () use ($data): CharterRequest {
            $customerData = $data['customer'];
            $customer = Customer::query()->where('phone', $customerData['phone'])->first();
            $customer ??= Customer::query()->create($customerData);
            $request = CharterRequest::query()->create([...Arr::except($data, ['customer', 'segments']), 'request_number' => $this->references->next('HCR'), 'customer_id' => $customer->id, 'status' => CharterRequestStatus::New, 'total_passengers' => $data['adults'] + $data['children'] + $data['infants'], 'submitted_at' => now()]);

            foreach ($data['segments'] as $index => $segment) {
                $request->segments()->create([...$segment, 'sequence' => $index + 1]);
            }
            $request->statusHistories()->create(['to_status' => CharterRequestStatus::New->value]);

            return $request->load('customer', 'segments');
        });
    }

    public function transition(CharterRequest $request, CharterRequestStatus $status, User $user, ?string $notes): CharterRequest
    {
        $allowed = [
            'new' => [CharterRequestStatus::Reviewing], 'reviewing' => [CharterRequestStatus::OperatorSearch, CharterRequestStatus::Lost, CharterRequestStatus::Cancelled], 'operator-search' => [CharterRequestStatus::AwaitingOperatorQuote, CharterRequestStatus::Lost, CharterRequestStatus::Cancelled], 'awaiting-operator-quote' => [CharterRequestStatus::QuoteReceived, CharterRequestStatus::Lost, CharterRequestStatus::Cancelled], 'quote-received' => [CharterRequestStatus::CustomerQuoteSent, CharterRequestStatus::OperatorSearch, CharterRequestStatus::Cancelled], 'customer-quote-sent' => [CharterRequestStatus::Negotiation, CharterRequestStatus::Accepted, CharterRequestStatus::Lost, CharterRequestStatus::Cancelled], 'negotiation' => [CharterRequestStatus::CustomerQuoteSent, CharterRequestStatus::Accepted, CharterRequestStatus::Lost, CharterRequestStatus::Cancelled], 'accepted' => [CharterRequestStatus::PaymentPending, CharterRequestStatus::Cancelled], 'payment-pending' => [CharterRequestStatus::Confirmed, CharterRequestStatus::Cancelled], 'confirmed' => [CharterRequestStatus::Completed, CharterRequestStatus::Cancelled],
        ];
        if (! in_array($status, $allowed[$request->status->value] ?? [], true)) {
            throw ValidationException::withMessages(['status' => 'This status transition is not allowed.']);
        }

        return DB::transaction(function () use ($request, $status, $user, $notes): CharterRequest {
            $from = $request->status;
            $request->update(['status' => $status]);
            $request->statusHistories()->create(['from_status' => $from->value, 'to_status' => $status->value, 'changed_by_user_id' => $user->id, 'notes' => $notes]);

            return $request->refresh();
        });
    }
}
