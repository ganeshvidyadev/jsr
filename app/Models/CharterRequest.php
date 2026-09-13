<?php

namespace App\Models;

use App\Enums\CharterPurpose;
use App\Enums\CharterRequestStatus;
use App\Enums\TripType;
use Database\Factories\CharterRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['request_number', 'customer_id', 'charter_type_id', 'assigned_user_id', 'trip_type', 'status', 'purpose', 'adults', 'children', 'infants', 'total_passengers', 'approximate_baggage', 'preferred_helicopter_type', 'budget_amount', 'currency', 'hotel_required', 'luxury_car_required', 'ground_transportation_required', 'special_assistance', 'notes', 'submitted_at'])]
class CharterRequest extends Model
{
    /** @use HasFactory<CharterRequestFactory> */
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return ['trip_type' => TripType::class, 'status' => CharterRequestStatus::class, 'purpose' => CharterPurpose::class, 'hotel_required' => 'boolean', 'luxury_car_required' => 'boolean', 'ground_transportation_required' => 'boolean', 'submitted_at' => 'datetime'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function charterType(): BelongsTo
    {
        return $this->belongsTo(CharterType::class);
    }

    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function segments(): HasMany
    {
        return $this->hasMany(CharterRequestSegment::class)->orderBy('sequence');
    }

    public function statusHistories(): MorphMany
    {
        return $this->morphMany(StatusHistory::class, 'statusable')->latest();
    }
}
