<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\FlightEstimateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AvailableAircraftTypeController extends Controller
{
    /**
     * Helicopter types able to fly the submitted journey for the passengers, with an indicative price.
     */
    public function __invoke(Request $request, FlightEstimateService $estimates): JsonResponse
    {
        $data = $request->validate([
            'aviation_service_id' => ['required', 'integer', 'exists:aviation_services,id'],
            'trip_type' => ['required', 'in:one-way,round-trip'],
            'departure_date' => ['required', 'date_format:Y-m-d'],
            'departure_time' => ['nullable', 'date_format:H:i'],
            'return_at' => ['nullable', 'date'],
            'passengers' => ['required', 'integer', 'between:1,30'],
            'passenger_weight_kg' => ['nullable', 'numeric', 'between:0,10000'],
            'baggage_kg' => ['nullable', 'numeric', 'between:0,10000'],
            'stops' => ['required', 'array', 'min:2', 'max:10'],
            'stops.*.location_id' => ['nullable', 'integer'],
            'stops.*.name' => ['nullable', 'string', 'max:255'],
            'stops.*.latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'stops.*.longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'stops.*.place_id' => ['nullable', 'string', 'max:255'],
            'stops.*.city' => ['nullable', 'string', 'max:120'],
            'stops.*.state' => ['nullable', 'string', 'max:120'],
        ]);

        try {
            $stops = $estimates->resolveStops($data['stops']);
        } catch (ValidationException $exception) {
            return response()->json(['types' => [], 'message' => collect($exception->errors())->flatten()->first()], 422);
        }

        $types = $estimates->availableTypes([
            ...$data,
            'stops' => $stops,
            'departure_at' => $data['departure_date'].' '.($data['departure_time'] ?? '09:00'),
            'return_at' => $data['trip_type'] === 'round-trip' ? ($data['return_at'] ?? null) : null,
        ]);

        $hasLocalBase = collect($types)->contains('local_base', true);
        $nearestBases = collect($types)->pluck('base_city')->filter()->unique()->values()->all();
        $routeCities = collect($stops)->pluck('city')->filter()->unique()->values()->all();

        return response()->json([
            'types' => $types,
            'has_local_base' => $hasLocalBase,
            'nearest_bases' => $nearestBases,
            'route_cities' => $routeCities,
            'permission_excluded' => collect($stops)->contains('location_type', 'non-airport'),
            'legs_km' => array_map(fn (float $leg): float => round($leg, 1), $estimates->legs($stops, $data['trip_type'])),
            'message' => $types === [] ? 'No helicopter type can fly this journey for the selected passengers. Try fewer passengers, add a refuelling stop or contact our team.' : null,
        ]);
    }
}
