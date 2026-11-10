<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'booking_number',
    'helicopter_package_id',
    'user_id',
    'operator_id',
    'aircraft_id',
    'customer_name',
    'customer_email',
    'customer_phone',
    'origin_helipad',
    'destination_venue',
    'departure_date',
    'departure_time',
    'passengers',
    'flight_hours',
    'hourly_rate',
    'base_amount',
    'margin_amount',
    'total_amount',
    'status',
    'payment_status',
    'payment_id',
    'special_notes',
    'vendor_notes',
    'paid_at',
])]
class PackageBooking extends Model
{
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'departure_date' => 'date',
            'flight_hours' => 'decimal:2',
            'hourly_rate' => 'decimal:2',
            'base_amount' => 'decimal:2',
            'margin_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(HelicopterPackage::class, 'helicopter_package_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }

    public function aircraft(): BelongsTo
    {
        return $this->belongsTo(Aircraft::class);
    }

    public function isPaid(): bool
    {
        return $this->paid_at !== null || $this->payment_status === 'paid';
    }
}
