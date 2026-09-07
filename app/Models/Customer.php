<?php

namespace App\Models;

use App\Enums\CustomerType;
use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['customer_number', 'customer_type', 'title', 'first_name', 'last_name', 'company', 'email', 'phone', 'whatsapp', 'address', 'city', 'state', 'country', 'gst_number', 'lead_source', 'assigned_sales_user_id', 'notes'])]
class Customer extends Model
{
    /** @use HasFactory<CustomerFactory> */
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return ['customer_type' => CustomerType::class];
    }

    public function assignedSalesUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_sales_user_id');
    }

    public function charterRequests(): HasMany
    {
        return $this->hasMany(CharterRequest::class);
    }
}
