<?php

namespace App\Models;

use Database\Factories\FlightAssignmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\URL;

#[Fillable(['flight_quotation_id', 'operator_id', 'status', 'rejection_reason', 'expires_at'])]
class FlightAssignment extends Model
{
    /** @use HasFactory<FlightAssignmentFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['expires_at' => 'datetime'];
    }

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(FlightQuotation::class, 'flight_quotation_id');
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }

    public function reviewUrl(): string
    {
        return URL::temporarySignedRoute('operator.flights.show', $this->expires_at, ['assignment' => $this->id]);
    }
}
