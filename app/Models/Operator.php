<?php

namespace App\Models;

use App\Enums\OperatorStatus;
use Database\Factories\OperatorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['operator_number', 'company_name', 'legal_name', 'contact_person', 'phone', 'whatsapp', 'email', 'website', 'address', 'city', 'state', 'country', 'gst_number', 'aviation_approval_details', 'insurance_information', 'base_location', 'operating_regions', 'emergency_contact', 'payment_terms', 'cancellation_policy', 'notes', 'status', 'verified_by_user_id', 'verified_at'])]
class Operator extends Model
{
    /** @use HasFactory<OperatorFactory> */
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return ['status' => OperatorStatus::class, 'operating_regions' => 'array', 'verified_at' => 'datetime'];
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
