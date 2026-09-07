<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'manufacturer', 'model', 'is_active'])]
class AircraftType extends Model
{
    //
}
