<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'slug', 'is_active'])]
class CharterType extends Model
{
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
