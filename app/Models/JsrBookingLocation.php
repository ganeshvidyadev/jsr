<?php

namespace App\Models;

use App\Enums\StopSource;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['jsr_booking_id', 'sequence', 'location_id', 'source', 'name', 'formatted_address', 'place_id', 'latitude', 'longitude', 'city', 'state', 'country', 'permission_required'])]
class JsrBookingLocation extends Model
{
    protected function casts(): array
    {
        return [
            'source' => StopSource::class,
            'latitude' => 'float',
            'longitude' => 'float',
            'permission_required' => 'boolean',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(JsrBooking::class, 'jsr_booking_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    /**
     * Convert a stop array (see JsrBooking::stopList()) into column values.
     *
     * @param  array<string, mixed>  $stop
     * @return array<string, mixed>
     */
    public static function attributesFromStop(array $stop, int $sequence): array
    {
        $type = $stop['location_type'] ?? 'non-airport';
        $source = $stop['source'] ?? match (true) {
            ! empty($stop['location_id']) && $type === 'airport' => StopSource::Airport->value,
            ! empty($stop['location_id']) => StopSource::Helipad->value,
            ! empty($stop['place_id']) => StopSource::Google->value,
            default => StopSource::Custom->value,
        };

        return [
            'sequence' => $sequence,
            'location_id' => $stop['location_id'] ?? null,
            'source' => $source,
            'name' => $stop['name'] ?? $stop['formatted_address'] ?? 'Location',
            'formatted_address' => $stop['formatted_address'] ?? null,
            'place_id' => $stop['place_id'] ?? null,
            'latitude' => $stop['latitude'] ?? null,
            'longitude' => $stop['longitude'] ?? null,
            'city' => $stop['city'] ?? null,
            'state' => $stop['state'] ?? null,
            'country' => $stop['country'] ?? null,
            'permission_required' => $type === 'non-airport',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toStop(): array
    {
        $type = match (true) {
            $this->permission_required => 'non-airport',
            $this->source === StopSource::Airport => 'airport',
            default => 'approved-helipad',
        };

        return [
            'name' => $this->name,
            'source' => $this->source->value,
            'place_id' => $this->place_id,
            'formatted_address' => $this->formatted_address ?: $this->name,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'location_type' => $type,
            'location_id' => $this->location_id,
            'city' => $this->city,
            'state' => $this->state,
            'country' => $this->country,
        ];
    }
}
