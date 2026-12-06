<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['aircraft_category_id', 'name', 'manufacturer', 'model', 'seat_capacity', 'max_range_km', 'is_active'])]
class AircraftType extends Model
{
    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'seat_capacity' => 'integer', 'max_range_km' => 'integer'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(AircraftCategory::class, 'aircraft_category_id');
    }

    public function aircraft(): HasMany
    {
        return $this->hasMany(Aircraft::class);
    }
}
