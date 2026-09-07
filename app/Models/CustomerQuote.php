<?php

namespace App\Models;

use App\Enums\CustomerQuoteStatus;
use Database\Factories\CustomerQuoteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['quote_number', 'charter_request_id', 'revision_number', 'supersedes_id', 'status', 'valid_until', 'inclusions', 'exclusions', 'payment_terms', 'cancellation_terms', 'customer_notes', 'internal_notes', 'acceptance_token', 'accepted_at', 'created_by_user_id'])]
class CustomerQuote extends Model
{
    /** @use HasFactory<CustomerQuoteFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['status' => CustomerQuoteStatus::class, 'valid_until' => 'datetime', 'accepted_at' => 'datetime'];
    }

    public function charterRequest(): BelongsTo
    {
        return $this->belongsTo(CharterRequest::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(CustomerQuoteOption::class);
    }
}
