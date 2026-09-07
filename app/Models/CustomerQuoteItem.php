<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['label', 'component_type', 'amount', 'is_customer_visible', 'sort_order'])]
class CustomerQuoteItem extends Model {}
