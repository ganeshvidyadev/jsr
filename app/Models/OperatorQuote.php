<?php

namespace App\Models;

use Database\Factories\OperatorQuoteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['quote_reference', 'operator_quote_request_id', 'charter_request_id', 'operator_id', 'aircraft_id', 'total_operator_cost', 'currency', 'valid_until', 'cancellation_terms', 'notes', 'recorded_by_user_id'])]
class OperatorQuote extends Model
{
    /** @use HasFactory<OperatorQuoteFactory> */
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return ['valid_until' => 'datetime'];
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }

    public function aircraft(): BelongsTo
    {
        return $this->belongsTo(Aircraft::class);
    }

    public function charterRequest(): BelongsTo
    {
        return $this->belongsTo(CharterRequest::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OperatorQuoteItem::class);
    }
}
