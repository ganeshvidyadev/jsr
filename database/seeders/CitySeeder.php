<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\State;
use Illuminate\Database\Seeder;
use RuntimeException;

class CitySeeder extends Seeder
{
    /**
     * Seed all Indian cities/districts from the India districts CSV dataset.
     */
    public function run(): void
    {
        if (State::query()->where('country_code', 'IN')->doesntExist()) {
            $this->call(StateSeeder::class);
        }

        $stateAliases = [
            'Keralam (Kerala)' => 'Kerala',
            'Delhi (NCT)' => 'Delhi',
        ];

        $stateIdsByName = State::query()
            ->where('country_code', 'IN')
            ->pluck('id', 'name')
            ->all();

        $csvPath = database_path('seeders/data/india_districts.csv');
        $handle = fopen($csvPath, 'rb');

        if ($handle === false) {
            throw new RuntimeException("Unable to open city seed file: {$csvPath}");
        }

        $now = now();
        $rows = [];

        try {
            fgetcsv($handle); // Skip header row

            while (($record = fgetcsv($handle)) !== false) {
                if (count($record) < 4) {
                    continue;
                }

                $rawStateName = trim((string) $record[2]);
                $districtName = trim((string) $record[3]);

                if ($rawStateName === '' || $districtName === '') {
                    continue;
                }

                $stateName = $stateAliases[$rawStateName] ?? $rawStateName;
                $stateId = $stateIdsByName[$stateName] ?? null;

                if ($stateId === null) {
                    throw new RuntimeException("State not found for city seed row: {$rawStateName}");
                }

                $rows[] = [
                    'state_id' => $stateId,
                    'name' => $districtName,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        } finally {
            fclose($handle);
        }

        foreach (array_chunk($rows, 250) as $chunk) {
            City::query()->upsert($chunk, ['state_id', 'name'], ['is_active', 'updated_at']);
        }
    }
}
