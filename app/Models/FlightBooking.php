<?php

namespace App\Models;

use App\Enums\FlightStatus;
use Database\Factories\FlightBookingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['flight_quotation_id', 'flight_payment_id', 'number', 'invoice_number', 'status', 'instructions', 'company_snapshot', 'confirmed_at'])]
class FlightBooking extends Model
{
    /** @use HasFactory<FlightBookingFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['instructions' => 'array', 'company_snapshot' => 'array', 'confirmed_at' => 'datetime', 'status' => FlightStatus::class];
    }

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(FlightQuotation::class, 'flight_quotation_id');
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(FlightPayment::class, 'flight_payment_id');
    }
}
