<?php

namespace App\Models;

use Database\Factories\CharterRequestSegmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['charter_request_id', 'sequence', 'origin_location_id', 'destination_location_id', 'origin_text', 'destination_text', 'departure_date', 'preferred_departure_time'])]
class CharterRequestSegment extends Model
{
    /** @use HasFactory<CharterRequestSegmentFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['departure_date' => 'date'];
    }

    public function charterRequest(): BelongsTo
    {
        return $this->belongsTo(CharterRequest::class);
    }

    public function originLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'origin_location_id')->withTrashed();
    }

    public function destinationLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'destination_location_id')->withTrashed();
    }
}
