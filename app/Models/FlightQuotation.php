<?php

namespace App\Models;

use App\Enums\FlightStatus;
use Database\Factories\FlightQuotationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\URL;

#[Fillable(['reference', 'user_id', 'aviation_service_id', 'aircraft_id', 'customer_name', 'email', 'mobile', 'trip_type', 'pickup', 'dropoff', 'departure_at', 'return_at', 'passengers', 'passenger_weight_kg', 'baggage_kg', 'currency', 'status', 'approved_revision_id', 'submitted_at'])]
class FlightQuotation extends Model
{
    /** @use HasFactory<FlightQuotationFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['pickup' => 'array', 'dropoff' => 'array', 'departure_at' => 'datetime', 'return_at' => 'datetime', 'submitted_at' => 'datetime', 'passenger_weight_kg' => 'decimal:2', 'baggage_kg' => 'decimal:2', 'status' => FlightStatus::class];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(AviationService::class, 'aviation_service_id');
    }

    public function aircraft(): BelongsTo
    {
        return $this->belongsTo(Aircraft::class);
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(FlightRevision::class)->orderBy('number');
    }

    public function approvedRevision(): BelongsTo
    {
        return $this->belongsTo(FlightRevision::class, 'approved_revision_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(FlightAssignment::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(FlightPayment::class);
    }

    public function booking(): HasOne
    {
        return $this->hasOne(FlightBooking::class);
    }

    public function customerUrl(): string
    {
        return URL::temporarySignedRoute('flights.show', now()->addDays(7), ['quotation' => $this->id]);
    }
}
