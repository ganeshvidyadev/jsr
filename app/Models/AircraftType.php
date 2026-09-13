<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['aircraft_category_id', 'name', 'manufacturer', 'model', 'is_active'])]
class AircraftType extends Model
{
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(AircraftCategory::class, 'aircraft_category_id');
    }
}
