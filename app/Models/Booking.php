<?php

namespace App\Models;

use App\Enums\BookingStatus;
use Database\Factories\BookingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['booking_number', 'charter_request_id', 'customer_id', 'customer_quote_option_id', 'operator_id', 'aircraft_id', 'total_amount', 'paid_amount', 'outstanding_amount', 'currency', 'status', 'operator_confirmed_at', 'operator_confirmed_by_user_id', 'operator_confirmation_notes'])]
class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return ['status' => BookingStatus::class, 'operator_confirmed_at' => 'datetime'];
    }

    public function quoteOption(): BelongsTo
    {
        return $this->belongsTo(CustomerQuoteOption::class, 'customer_quote_option_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
