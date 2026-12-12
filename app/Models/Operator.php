<?php

namespace App\Models;

use App\Enums\OperatorStatus;
use Database\Factories\OperatorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;

#[Fillable([
    'operator_number',
    'company_name',
    'legal_name',
    'contact_person',
    'phone',
    'whatsapp',
    'email',
    'website',
    'address',
    'city',
    'state',
    'country',
    'gst_number',
    'aviation_approval_details',
    'insurance_information',
    'base_location',
    'operating_regions',
    'emergency_contact',
    'payment_terms',
    'quotation_validity_days',
    'default_minimum_hours',
    'default_crew_halt_charge',
    'default_night_halt_charge',
    'default_baggage_allowance_kg',
    'cancellation_policy',
    'cancellation_slabs',
    'notes',
    'status',
    'user_id',
    'verified_by_user_id',
    'verified_at',
])]
class Operator extends Model
{
    /** @use HasFactory<OperatorFactory> */
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'status' => OperatorStatus::class,
            'operating_regions' => 'array',
            'cancellation_slabs' => 'array',
            'quotation_validity_days' => 'integer',
            'default_minimum_hours' => 'decimal:2',
            'default_crew_halt_charge' => 'decimal:2',
            'default_night_halt_charge' => 'decimal:2',
            'default_baggage_allowance_kg' => 'decimal:2',
            'verified_at' => 'datetime',
        ];
    }

    public function primaryUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'operator_id');
    }

    /**
     * @return Collection<int, User>
     */
    public function portalUsers(): Collection
    {
        $users = $this->users()->get();
        if ($this->user_id && ! $users->contains('id', $this->user_id)) {
            $primary = $this->primaryUser;
            if ($primary) {
                $users->prepend($primary);
            }
        }

        return $users;
    }

    public function hasPortalAccount(): bool
    {
        return $this->user_id !== null || $this->users()->exists();
    }

    public function aircraft(): HasMany
    {
        return $this->hasMany(Aircraft::class);
    }

    public function statusHistories(): MorphMany
    {
        return $this->morphMany(StatusHistory::class, 'statusable')->latest();
    }
}
