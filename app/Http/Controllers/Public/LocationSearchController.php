<?php

namespace App\Http\Controllers\Public;

use App\Enums\LocationType;
use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Location;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class LocationSearchController extends Controller
{
    /**
     * Search active helipads, airports, and Indian cities/districts.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $query = trim((string) $request->query('q', ''));
        $results = collect();

        if (Schema::hasTable('locations')) {
            $locations = Location::query()
                ->where('is_active', true)
                ->when($query !== '', function (Builder $builder) use ($query): void {
                    $like = '%'.$query.'%';
                    $builder->where(function (Builder $nested) use ($like): void {
                        $nested->where('name', 'like', $like)
                            ->orWhere('city', 'like', $like)
                            ->orWhere('state', 'like', $like)
                            ->orWhere('code', 'like', $like);
                    });
                })
                ->when($query !== '', function (Builder $builder) use ($query): void {
                    $prefix = $query.'%';
                    $builder->orderByRaw(
                        'CASE WHEN name LIKE ? THEN 0 WHEN city LIKE ? THEN 1 WHEN code LIKE ? THEN 2 ELSE 3 END',
                        [$prefix, $prefix, $prefix]
                    );
                })
                ->orderBy('name')
                ->limit(15)
                ->get();

            $results = $locations->map(function (Location $location): array {
                $badge = match ($location->location_type) {
                    LocationType::Airport => 'Airport',
                    LocationType::Helipad => 'Helipad',
                    LocationType::PrivateLandingSite => 'Private Helipad',
                    LocationType::TemporaryLandingSite => 'Temporary Pad',
                    default => 'Landing Site',
                };

                $subtitle = collect([$location->city, $location->state])
                    ->filter()
                    ->implode(', ');

                return [
                    'id' => $location->id,
                    'kind' => 'location',
                    'name' => $location->name,
                    'value' => $location->city ? "{$location->name}, {$location->city}" : $location->name,
                    'subtitle' => $subtitle,
                    'code' => $location->code,
                    'badge' => $badge,
                    'has_coordinates' => $location->latitude !== null && $location->longitude !== null,
                    'landing_site' => $location->location_type === LocationType::Airport
                        || ($location->location_type === LocationType::Helipad && $location->landing_approved),
                ];
            });
        }

        if ($query !== '' && mb_strlen($query) >= 2 && $results->count() < 15 && Schema::hasTable('cities')) {
            $remaining = 15 - $results->count();
            $like = '%'.$query.'%';

            $cities = City::query()
                ->with('state:id,name')
                ->where('is_active', true)
                ->whereHas('state', fn (Builder $stateQuery): Builder => $stateQuery->where('is_active', true))
                ->where(function (Builder $builder) use ($like): void {
                    $builder->where('name', 'like', $like)
                        ->orWhereHas('state', fn (Builder $stateQuery): Builder => $stateQuery->where('name', 'like', $like));
                })
                ->orderBy('name')
                ->limit($remaining)
                ->get();

            foreach ($cities as $city) {
                $stateName = $city->state?->name;
                $label = $stateName ? "{$city->name}, {$stateName}" : $city->name;

                $results->push([
                    'id' => null,
                    'kind' => 'city',
                    'name' => $city->name,
                    'value' => $label,
                    'subtitle' => $stateName ? "{$stateName}, India" : 'India',
                    'code' => null,
                    'badge' => 'City',
                ]);
            }
        }

        return response()->json($results->values());
    }
}
