<?php

namespace App\Models;

use App\Enums\AircraftStatus;
use Database\Factories\AircraftFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['operator_id', 'aircraft_type_id', 'registration_number', 'passenger_capacity', 'crew_capacity', 'base_location', 'range_km', 'cruise_speed_kmh', 'baggage_capacity', 'year', 'description', 'status'])]
class Aircraft extends Model
{
    /** @use HasFactory<AircraftFactory> */
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return ['status' => AircraftStatus::class];
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(AircraftType::class, 'aircraft_type_id');
    }
}
