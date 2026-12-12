<?php

namespace App\Models;

use App\Enums\AircraftStatus;
use App\Services\FlightMoney;
use Database\Factories\AircraftFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'operator_id',
    'aircraft_type_id',
    'registration_number',
    'passenger_capacity',
    'crew_capacity',
    'base_location',
    'range_km',
    'cruise_speed_kmh',
    'baggage_capacity',
    'year',
    'description',
    'status',
    'hourly_price',
    'fuel_surcharge_per_hour',
    'minimum_hours',
    'crew_halt_charge',
    'night_halt_charge',
    'pricing_notes',
    'maximum_passenger_weight_kg',
    'maximum_baggage_kg',
])]
class Aircraft extends Model
{
    /** @use HasFactory<AircraftFactory> */
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'status' => AircraftStatus::class,
            'hourly_price' => 'decimal:2',
            'fuel_surcharge_per_hour' => 'decimal:2',
            'minimum_hours' => 'decimal:2',
            'crew_halt_charge' => 'decimal:2',
            'night_halt_charge' => 'decimal:2',
            'maximum_passenger_weight_kg' => 'decimal:2',
            'maximum_baggage_kg' => 'decimal:2',
            'images' => 'array',
        ];
    }

    /**
     * Effective hourly charter rate including any per-hour fuel surcharge.
     */
    public function effectiveHourlyPrice(): string
    {
        $baseMinor = FlightMoney::minor((string) ($this->hourly_price ?? '0'));
        $fuelMinor = FlightMoney::minor((string) ($this->fuel_surcharge_per_hour ?? '0'));

        return FlightMoney::decimal($baseMinor + $fuelMinor);
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(AviationService::class);
    }

    public function base(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'base_location_id');
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(AircraftType::class, 'aircraft_type_id');
    }
}
