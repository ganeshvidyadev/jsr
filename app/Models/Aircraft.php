<?php

namespace App\Models;

use App\Enums\AircraftStatus;
use App\Services\FlightMoney;
use Database\Factories\AircraftFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'operator_id',
    'aircraft_type_id',
    'registration_number',
    'passenger_capacity',
    'crew_capacity',
    'base_location',
    'range_km',
    'cruise_speed_kmh',
    'baggage_capacity',
    'year',
    'description',
    'status',
    'hourly_price',
    'fuel_surcharge_per_hour',
    'minimum_hours',
    'crew_halt_charge',
    'night_halt_charge',
    'pricing_notes',
    'maximum_passenger_weight_kg',
    'maximum_baggage_kg',
    'min_baggage_allowance_kg',
    'booking_terms',
    'cancellation_policy',
    'cancellation_slabs',
])]
class Aircraft extends Model
{
    /** @use HasFactory<AircraftFactory> */
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'status' => AircraftStatus::class,
            'hourly_price' => 'decimal:2',
            'fuel_surcharge_per_hour' => 'decimal:2',
            'minimum_hours' => 'decimal:2',
            'crew_halt_charge' => 'decimal:2',
            'night_halt_charge' => 'decimal:2',
            'maximum_passenger_weight_kg' => 'decimal:2',
            'maximum_baggage_kg' => 'decimal:2',
            'min_baggage_allowance_kg' => 'decimal:2',
            'cancellation_slabs' => 'array',
            'images' => 'array',
        ];
    }

    /**
     * Effective hourly charter rate including any per-hour fuel surcharge.
     */
    public function effectiveHourlyPrice(): string
    {
        $baseMinor = FlightMoney::minor((string) ($this->hourly_price ?? '0'));
        $fuelMinor = FlightMoney::minor((string) ($this->fuel_surcharge_per_hour ?? '0'));

        return FlightMoney::decimal($baseMinor + $fuelMinor);
    }

    /**
     * Minimum per-passenger baggage allowance (kg), falling back to operator defaults.
     */
    public function resolvedMinBaggageAllowanceKg(): ?float
    {
        $value = $this->min_baggage_allowance_kg ?? $this->operator?->default_baggage_allowance_kg;

        return $value !== null ? (float) $value : null;
    }

    /**
     * Booking terms lines to display during customer quotation and booking.
     *
     * @return list<string>
     */
    public function resolvedBookingTerms(): array
    {
        $raw = trim((string) ($this->booking_terms ?? ''));
        if ($raw !== '') {
            $lines = preg_split('/\R+/', $raw) ?: [];

            return array_values(array_filter(array_map(
                static fn (string $line): string => trim((string) preg_replace('/^[•\-\*]\s*/u', '', trim($line))),
                $lines
            )));
        }

        $terms = [];
        $operator = $this->operator;

        if ($operator && filled($operator->payment_terms)) {
            foreach (preg_split('/\R+/', trim((string) $operator->payment_terms)) ?: [] as $line) {
                $clean = trim((string) preg_replace('/^[•\-\*]\s*/u', '', trim($line)));
                if ($clean !== '') {
                    $terms[] = $clean;
                }
            }
        }
        if ($operator?->quotation_validity_days) {
            $terms[] = 'Quotation validity: '.$operator->quotation_validity_days.' days.';
        }
        if ((float) ($this->minimum_hours ?? 0) > 0) {
            $minHrs = rtrim(rtrim((string) $this->minimum_hours, '0'), '.');
            $terms[] = 'Minimum billing: '.$minHrs.' hour'.((float) $this->minimum_hours === 1.0 ? '' : 's').' per day.';
        }
        if (($minBaggage = $this->resolvedMinBaggageAllowanceKg()) !== null) {
            $terms[] = 'Minimum baggage allowance: '.rtrim(rtrim((string) $minBaggage, '0'), '.').' kg per passenger.';
        }
        $crewHalt = $this->crew_halt_charge ?? $operator?->default_crew_halt_charge;
        if ((float) ($crewHalt ?? 0) > 0) {
            $terms[] = 'Crew halt: ₹'.number_format((float) $crewHalt, 0).' (for extended halt).';
        }
        $nightHalt = $this->night_halt_charge ?? $operator?->default_night_halt_charge;
        if ((float) ($nightHalt ?? 0) > 0) {
            $terms[] = 'Night halt: ₹'.number_format((float) $nightHalt, 0).'.';
        }
        if (filled($this->pricing_notes)) {
            $terms[] = trim((string) $this->pricing_notes);
        }

        return $terms;
    }

    /**
     * Structured cancellation slabs, falling back to operator slabs.
     *
     * @return list<array{window:string,penalty_percent:float|int}>
     */
    public function resolvedCancellationSlabs(): array
    {
        if (is_array($this->cancellation_slabs) && $this->cancellation_slabs !== []) {
            return array_values($this->cancellation_slabs);
        }

        $operatorSlabs = $this->operator?->cancellation_slabs;

        return is_array($operatorSlabs) ? array_values($operatorSlabs) : [];
    }

    /**
     * Cancellation policy notes, falling back to operator policy notes.
     */
    public function resolvedCancellationPolicy(): ?string
    {
        $policy = trim((string) ($this->cancellation_policy ?? ''));
        if ($policy !== '') {
            return $policy;
        }

        $operatorPolicy = trim((string) ($this->operator?->cancellation_policy ?? ''));

        return $operatorPolicy !== '' ? $operatorPolicy : null;
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(AviationService::class);
    }

    public function base(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'base_location_id');
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(AircraftType::class, 'aircraft_type_id');
    }
}
