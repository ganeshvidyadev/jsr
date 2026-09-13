<?php

namespace App\Models;

use Database\Factories\FlightPaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['flight_quotation_id', 'flight_revision_id', 'reference', 'gateway_order_id', 'gateway_payment_id', 'gateway_refund_id', 'status', 'amount', 'refunded_amount', 'currency', 'paid_at'])]
class FlightPayment extends Model
{
    /** @use HasFactory<FlightPaymentFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'refunded_amount' => 'decimal:2', 'paid_at' => 'datetime'];
    }

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(FlightQuotation::class, 'flight_quotation_id');
    }

    public function revision(): BelongsTo
    {
        return $this->belongsTo(FlightRevision::class, 'flight_revision_id');
    }
}
