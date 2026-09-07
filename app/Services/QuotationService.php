<?php

namespace App\Services;

use App\Enums\CharterRequestStatus;
use App\Enums\CustomerQuoteStatus;
use App\Models\Aircraft;
use App\Models\CharterRequest;
use App\Models\CustomerQuote;
use App\Models\CustomerQuoteOption;
use App\Models\OperatorQuote;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class QuotationService
{
    public function __construct(private readonly ReferenceNumberService $references, private readonly PricingService $pricing) {}

    /** @param array<string,mixed> $data */
    public function recordOperatorQuote(array $data, User $user): OperatorQuote
    {
        $aircraft = Aircraft::query()->findOrFail($data['aircraft_id']);
        if ($aircraft->operator_id !== (int) $data['operator_id']) {
            throw ValidationException::withMessages(['aircraft_id' => 'The aircraft does not belong to the selected operator.']);
        }
        $total = collect($data['items'])->sum('amount');

        return DB::transaction(function () use ($data, $user, $total): OperatorQuote {
            $quote = OperatorQuote::query()->create([...Arr::except($data, ['items']), 'quote_reference' => $data['quote_reference'] ?: $this->references->next('OQ'), 'total_operator_cost' => $total, 'recorded_by_user_id' => $user->id]);
            foreach ($data['items'] as $index => $item) {
                $quote->items()->create([...$item, 'sort_order' => $index]);
            }

            return $quote->load('items', 'aircraft', 'operator');
        });
    }

    /** @param array<string,mixed> $data */
    public function createCustomerQuote(array $data, User $user): CustomerQuote
    {
        $request = CharterRequest::query()->findOrFail($data['charter_request_id']);
        $operatorQuotes = OperatorQuote::query()->whereIn('id', $data['operator_quote_ids'])->get();
        if ($operatorQuotes->count() !== count($data['operator_quote_ids']) || $operatorQuotes->contains(fn ($quote) => $quote->charter_request_id !== $request->id)) {
            throw ValidationException::withMessages(['operator_quote_ids' => 'Every operator quote must belong to this charter request.']);
        }

        return DB::transaction(function () use ($data, $user, $request, $operatorQuotes): CustomerQuote {
            $revision = CustomerQuote::query()->where('charter_request_id', $request->id)->max('revision_number') + 1;
            $previous = CustomerQuote::query()->where('charter_request_id', $request->id)->latest('revision_number')->first();
            if ($previous) {
                $previous->update(['status' => CustomerQuoteStatus::Superseded]);
            }
            $quote = CustomerQuote::query()->create([...Arr::only($data, ['valid_until', 'inclusions', 'exclusions', 'payment_terms', 'cancellation_terms', 'customer_notes', 'internal_notes']), 'quote_number' => $this->references->next('HQ'), 'charter_request_id' => $request->id, 'revision_number' => $revision, 'supersedes_id' => $previous?->id, 'status' => CustomerQuoteStatus::Sent, 'acceptance_token' => hash('sha256', random_bytes(32)), 'created_by_user_id' => $user->id]);
            foreach ($operatorQuotes as $operatorQuote) {
                $price = $this->pricing->calculate($operatorQuote->total_operator_cost, $data['brokerage_method'], $data['brokerage_value'], $data['service_fee'] ?? 0, 0, $data['tax_basis_points'] ?? 0);
                $quote->options()->create(['operator_quote_id' => $operatorQuote->id, 'title' => $operatorQuote->aircraft->registration_number.' charter option', 'operator_cost' => $price['operator_cost'], 'brokerage_amount' => $price['brokerage_amount'], 'service_fee' => $price['service_fee'], 'tax_amount' => $price['tax_amount'], 'total_amount' => $price['total_amount'], 'currency' => $operatorQuote->currency]);
            }
            $request->update(['status' => CharterRequestStatus::CustomerQuoteSent]);

            return $quote->load('options.operatorQuote.aircraft', 'charterRequest.customer');
        });
    }

    public function accept(CustomerQuote $quote, CustomerQuoteOption $option): CustomerQuoteOption
    {
        if ($quote->status !== CustomerQuoteStatus::Sent || $quote->valid_until->isPast() || $option->customer_quote_id !== $quote->id) {
            throw ValidationException::withMessages(['quote' => 'This quotation cannot be accepted.']);
        }

        return DB::transaction(function () use ($quote, $option): CustomerQuoteOption {
            $quote->options()->update(['is_selected' => false]);
            $option->update(['is_selected' => true]);
            $quote->update(['status' => CustomerQuoteStatus::Accepted, 'accepted_at' => now()]);
            $quote->charterRequest()->update(['status' => CharterRequestStatus::Accepted]);

            return $option->refresh();
        });
    }
}
