<?php

namespace App\Models;

use Database\Factories\FlightRevisionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

#[Fillable(['flight_quotation_id', 'flight_assignment_id', 'aircraft_id', 'number', 'kind', 'air_distance_km', 'flight_hours', 'billable_hours', 'ferry_hours', 'hourly_price', 'total', 'currency', 'permission_required', 'permission_cost_unknown', 'availability_confirmed', 'notes', 'valid_until', 'snapshot'])]
class FlightRevision extends Model
{
    /** @use HasFactory<FlightRevisionFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['snapshot' => 'array', 'permission_required' => 'boolean', 'permission_cost_unknown' => 'boolean', 'availability_confirmed' => 'boolean', 'valid_until' => 'datetime', 'air_distance_km' => 'decimal:3', 'flight_hours' => 'decimal:4', 'billable_hours' => 'decimal:4', 'ferry_hours' => 'decimal:4', 'hourly_price' => 'decimal:2', 'total' => 'decimal:2'];
    }

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(FlightQuotation::class, 'flight_quotation_id');
    }

    public function aircraft(): BelongsTo
    {
        return $this->belongsTo(Aircraft::class);
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(FlightAssignment::class, 'flight_assignment_id');
    }

    public function charges(): Collection
    {
        return DB::table('flight_charges')->where('flight_revision_id', $this->id)->orderBy('id')->get();
    }
}
