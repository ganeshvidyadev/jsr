<?php

namespace Database\Seeders;

use App\Enums\LocationType;
use App\Models\Location;
use Illuminate\Database\Seeder;
use RuntimeException;

class HelipadSeeder extends Seeder
{
    /**
     * Seed all 96 Indian helipads, heliports, and charter airports from CSV into locations.
     */
    public function run(): void
    {
        $csvPath = database_path('seeders/data/india_helipads.csv');
        $handle = fopen($csvPath, 'rb');

        if ($handle === false) {
            throw new RuntimeException("Unable to open helipad seed file: {$csvPath}");
        }

        $stateAliases = [
            'Delhi (NCT)' => 'Delhi',
            'Keralam (Kerala)' => 'Kerala',
        ];

        $usedCodes = Location::query()
            ->withTrashed()
            ->whereNotNull('code')
            ->pluck('id', 'code')
            ->all();

        try {
            fgetcsv($handle); // Skip header row

            while (($record = fgetcsv($handle)) !== false) {
                if (count($record) < 10) {
                    continue;
                }

                $slNo = (int) trim((string) $record[0]);
                $rawState = trim((string) $record[1]);
                $city = trim((string) $record[2]);
                $facilityName = trim((string) $record[3]);
                $facilityType = trim((string) $record[4]);
                $compatibility = trim((string) $record[5]);
                $ownership = trim((string) $record[6]);
                $rawCode = trim((string) $record[7]);
                $coordinates = trim((string) $record[8]);
                $operationalNotes = trim((string) $record[9]);

                if ($facilityName === '' || $city === '') {
                    continue;
                }

                $state = $stateAliases[$rawState] ?? $rawState;
                [$latitude, $longitude] = $this->parseCoordinates($coordinates);
                $locationType = $this->resolveLocationType($facilityType, $ownership);
                $isPrivateOrRestricted = $this->requiresLandingPermission($facilityType, $ownership);

                $location = Location::query()
                    ->withTrashed()
                    ->where('name', $facilityName)
                    ->where('city', $city)
                    ->first();

                if ($location === null) {
                    $location = new Location;
                }

                $code = $location->code;
                if ($code === null) {
                    $code = $this->resolveUniqueCode($rawCode, $slNo, $usedCodes);
                }
                $usedCodes[$code] = $location->id ?? 0;

                $notes = sprintf(
                    '%s | Type: %s | Compatibility: %s | Ownership: %s | ICAO/Ref: %s',
                    $operationalNotes,
                    $facilityType,
                    $compatibility,
                    $ownership,
                    $rawCode !== '' ? $rawCode : 'N/A'
                );

                $location->forceFill([
                    'name' => $facilityName,
                    'code' => $code,
                    'city' => $city,
                    'state' => $state,
                    'country' => 'India',
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'location_type' => $locationType,
                    'landing_permission_required' => $isPrivateOrRestricted,
                    'landing_approved' => ! $isPrivateOrRestricted,
                    'formatted_address' => "{$facilityName}, {$city}, {$state}, India",
                    'notes' => $notes,
                    'is_active' => true,
                ]);

                if ($location->trashed()) {
                    $location->restore();
                } else {
                    $location->save();
                }
            }
        } finally {
            fclose($handle);
        }
    }

    /**
     * Parse comma-separated coordinates into [latitude, longitude].
     *
     * @return array{0: float|null, 1: float|null}
     */
    private function parseCoordinates(string $coordinates): array
    {
        $parts = array_map('trim', explode(',', $coordinates));

        if (count($parts) !== 2 || ! is_numeric($parts[0]) || ! is_numeric($parts[1])) {
            return [null, null];
        }

        return [round((float) $parts[0], 7), round((float) $parts[1], 7)];
    }

    /**
     * Map CSV facility type and ownership to LocationType enum.
     */
    private function resolveLocationType(string $facilityType, string $ownership): LocationType
    {
        $typeLower = strtolower($facilityType);
        $ownerLower = strtolower($ownership);

        if (
            str_contains($typeLower, 'airport')
            || str_contains($typeLower, 'aerodrome')
            || str_contains($typeLower, 'airfield')
            || str_contains($typeLower, 'enclave')
        ) {
            return LocationType::Airport;
        }

        if (
            str_contains($typeLower, 'private')
            || str_contains($typeLower, 'rooftop')
            || str_contains($typeLower, 'industrial')
            || str_starts_with($ownerLower, 'private')
        ) {
            return LocationType::PrivateLandingSite;
        }

        return LocationType::Helipad;
    }

    /**
     * Determine if landing permission clearance is required before operation.
     */
    private function requiresLandingPermission(string $facilityType, string $ownership): bool
    {
        $combined = strtolower($facilityType.' '.$ownership);

        return str_starts_with(strtolower($ownership), 'private')
            || str_contains($combined, 'rooftop')
            || str_contains($combined, 'industrial')
            || str_contains($combined, 'permit');
    }

    /**
     * Resolve a unique location code within the 20-char column limit.
     *
     * @param  array<string, int>  $usedCodes
     */
    private function resolveUniqueCode(string $rawCode, int $slNo, array $usedCodes): string
    {
        $candidate = null;

        if ($rawCode !== '' && strtoupper($rawCode) !== 'N/A' && ! str_contains($rawCode, '(')) {
            $firstPart = trim(explode('/', $rawCode)[0]);
            if ($firstPart !== '' && strlen($firstPart) <= 20 && ! array_key_exists($firstPart, $usedCodes)) {
                $candidate = $firstPart;
            }
        }

        if ($candidate !== null) {
            return $candidate;
        }

        $fallback = 'HP-'.str_pad((string) $slNo, 3, '0', STR_PAD_LEFT);
        while (array_key_exists($fallback, $usedCodes)) {
            $slNo++;
            $fallback = 'HP-'.str_pad((string) $slNo, 3, '0', STR_PAD_LEFT);
        }

        return $fallback;
    }
}
