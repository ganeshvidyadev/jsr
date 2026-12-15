<?php

namespace App\Models;

use App\Enums\BookingType;
use App\Enums\FlightStatus;
use Database\Factories\JsrBookingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\URL;

/**
 * Single booking record for every JSR booking type (charter quotation and helicopter package).
 *
 * Stops are stored in `jsr_booking_locations`; `pickup` and `dropoff` are the first and last stop.
 *
 * @phpstan-type Stop array{name:string,source:string,place_id:?string,formatted_address:string,latitude:?float,longitude:?float,location_type:string,location_id:?int,city:?string,state:?string,country:?string}
 */
#[Fillable([
    'reference', 'booking_type', 'user_id', 'customer_name', 'email', 'mobile',
    'aviation_service_id', 'helicopter_package_id', 'aircraft_type_id', 'aircraft_id', 'operator_id',
    'trip_type', 'departure_at', 'return_at', 'passengers', 'passenger_weight_kg', 'baggage_kg',
    'flight_hours', 'hourly_rate', 'base_amount', 'margin_amount', 'tax_amount', 'total_amount', 'currency',
    'status', 'payment_status', 'payment_reference', 'payment_method', 'paid_at', 'marked_paid_by_user_id', 'payment_notes',
    'vendor_payment_status', 'vendor_paid_amount', 'vendor_payment_method', 'vendor_payment_reference', 'vendor_paid_at', 'vendor_paid_by_user_id', 'vendor_payment_notes',
    'approved_revision_id', 'permission_required',
    'booking_number', 'invoice_number', 'instructions', 'company_snapshot', 'confirmed_at',
    'reminder_24h_sent_at', 'reminder_2h_sent_at',
    'customer_notes', 'vendor_notes', 'submitted_at', 'pickup', 'dropoff',
])]
class JsrBooking extends Model
{
    /** @use HasFactory<JsrBookingFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'jsr_booking';

    /**
     * Stops assigned before the booking is persisted.
     *
     * @var list<array<string, mixed>>|null
     */
    private ?array $pendingStops = null;

    protected static function booted(): void
    {
        static::saved(function (JsrBooking $booking): void {
            $booking->persistPendingStops();
        });
    }

    protected function casts(): array
    {
        return [
            'booking_type' => BookingType::class,
            'status' => FlightStatus::class,
            'departure_at' => 'datetime',
            'return_at' => 'datetime',
            'submitted_at' => 'datetime',
            'paid_at' => 'datetime',
            'vendor_paid_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'reminder_24h_sent_at' => 'datetime',
            'reminder_2h_sent_at' => 'datetime',
            'instructions' => 'array',
            'company_snapshot' => 'array',
            'permission_required' => 'boolean',
            'passenger_weight_kg' => 'decimal:2',
            'baggage_kg' => 'decimal:2',
            'flight_hours' => 'decimal:2',
            'hourly_rate' => 'decimal:2',
            'base_amount' => 'decimal:2',
            'margin_amount' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'vendor_paid_amount' => 'decimal:2',
        ];
    }

    /**
     * Replace the ordered list of stops. They are written when the booking is saved.
     *
     * @param  list<array<string, mixed>>  $stops
     */
    public function setStops(array $stops): static
    {
        $this->pendingStops = array_values($stops);

        return $this;
    }

    /**
     * Ordered stops in the shape produced by FlightEstimateService::location().
     *
     * @return list<array<string, mixed>>
     */
    public function stopList(): array
    {
        if ($this->pendingStops !== null) {
            $stops = $this->pendingStops;
            ksort($stops);

            return array_values($stops);
        }
        if (! $this->exists) {
            return [];
        }

        return $this->stops->map(fn (JsrBookingLocation $stop): array => $stop->toStop())->values()->all();
    }

    /**
     * @return Attribute<array<string, mixed>|null, array<string, mixed>>
     */
    protected function pickup(): Attribute
    {
        return Attribute::make(
            get: fn (): ?array => $this->stopList()[0] ?? null,
            set: function (array $stop): array {
                $stops = $this->pendingStops ?? $this->stopList();
                $stops[0] = $stop;
                $this->pendingStops = $stops;

                return [];
            },
        );
    }

    /**
     * @return Attribute<array<string, mixed>|null, array<string, mixed>>
     */
    protected function dropoff(): Attribute
    {
        return Attribute::make(
            get: function (): ?array {
                $stops = $this->stopList();

                return count($stops) > 1 ? $stops[count($stops) - 1] : null;
            },
            set: function (array $stop): array {
                $stops = $this->pendingStops ?? $this->stopList();
                $stops[count($stops) < 2 ? 1 : array_key_last($stops)] = $stop;
                $this->pendingStops = $stops;

                return [];
            },
        );
    }

    /**
     * Human readable route, e.g. "Delhi Airport → Agra Helipad → Delhi Airport".
     */
    public function routeLabel(): string
    {
        $names = array_map(fn (array $stop): string => (string) ($stop['name'] ?? $stop['formatted_address'] ?? 'Location'), $this->stopList());
        if ($this->trip_type === 'round-trip' && $names !== []) {
            $names[] = $names[0];
        }

        return implode(' → ', $names);
    }

    public function hasNonLandingSiteStop(): bool
    {
        foreach ($this->stopList() as $stop) {
            if (($stop['location_type'] ?? null) === 'non-airport') {
                return true;
            }
        }

        return false;
    }

    public function isPackage(): bool
    {
        return $this->booking_type === BookingType::Package;
    }

    public function isPaid(): bool
    {
        return $this->paid_at !== null || $this->payment_status === 'paid';
    }

    public function isVendorPaid(): bool
    {
        return $this->vendor_paid_at !== null || $this->vendor_payment_status === 'paid';
    }

    public function markedPaidBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'marked_paid_by_user_id');
    }

    public function vendorPaidBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'vendor_paid_by_user_id');
    }

    public function stops(): HasMany
    {
        return $this->hasMany(JsrBookingLocation::class)->orderBy('sequence');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(AviationService::class, 'aviation_service_id');
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(HelicopterPackage::class, 'helicopter_package_id');
    }

    public function aircraftType(): BelongsTo
    {
        return $this->belongsTo(AircraftType::class);
    }

    public function aircraft(): BelongsTo
    {
        return $this->belongsTo(Aircraft::class);
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(FlightRevision::class)->orderBy('number');
    }

    public function approvedRevision(): BelongsTo
    {
        return $this->belongsTo(FlightRevision::class, 'approved_revision_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(FlightAssignment::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(FlightPayment::class);
    }

    public function customerUrl(): string
    {
        if ($this->isPackage()) {
            return route('packages.confirmation', $this);
        }

        return URL::temporarySignedRoute('flights.show', now()->addDays(7), ['quotation' => $this->id]);
    }

    private function persistPendingStops(): void
    {
        if ($this->pendingStops === null) {
            return;
        }
        $stops = $this->stopList();
        $this->pendingStops = null;
        $this->stops()->delete();
        foreach ($stops as $index => $stop) {
            $this->stops()->create(JsrBookingLocation::attributesFromStop($stop, $index + 1));
        }
        $this->unsetRelation('stops');
    }
}
