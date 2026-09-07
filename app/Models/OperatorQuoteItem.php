<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['label', 'component_type', 'amount', 'sort_order'])]
class OperatorQuoteItem extends Model {}
