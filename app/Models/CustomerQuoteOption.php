<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['customer_quote_id', 'operator_quote_id', 'title', 'operator_cost', 'brokerage_amount', 'service_fee', 'tax_amount', 'total_amount', 'currency', 'is_selected'])]
class CustomerQuoteOption extends Model
{
    protected function casts(): array
    {
        return ['is_selected' => 'boolean'];
    }

    public function customerQuote(): BelongsTo
    {
        return $this->belongsTo(CustomerQuote::class);
    }

    public function operatorQuote(): BelongsTo
    {
        return $this->belongsTo(OperatorQuote::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(CustomerQuoteItem::class);
    }
}
