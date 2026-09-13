<?php

namespace App\Models;

use Database\Factories\AviationServiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['name', 'description', 'is_active'])]
class AviationService extends Model
{
    /** @use HasFactory<AviationServiceFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function aircraft(): BelongsToMany
    {
        return $this->belongsToMany(Aircraft::class);
    }
}
