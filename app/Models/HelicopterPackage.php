<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'name',
    'slug',
    'package_type',
    'description',
    'inclusions',
    'exclusions',
    'itinerary_legs',
    'available_helipads',
    'hourly_price',
    'total_flight_hours',
    'total_price',
    'pricing_model',
    'location_permission_note',
    'operator_id',
    'aircraft_id',
    'featured_image',
    'is_active',
])]
class HelicopterPackage extends Model
{
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'itinerary_legs' => 'array',
            'available_helipads' => 'array',
            'hourly_price' => 'decimal:2',
            'total_flight_hours' => 'decimal:2',
            'total_price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }

    public function aircraft(): BelongsTo
    {
        return $this->belongsTo(Aircraft::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(PackageBooking::class);
    }
}
