<?php

namespace Database\Seeders;

use App\Models\AircraftType;
use Illuminate\Database\Seeder;

class MasterDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach ([['name' => 'Light Single Engine', 'manufacturer' => null, 'model' => null], ['name' => 'Light Twin Engine', 'manufacturer' => null, 'model' => null], ['name' => 'Medium Twin Engine', 'manufacturer' => null, 'model' => null], ['name' => 'Heavy Twin Engine', 'manufacturer' => null, 'model' => null]] as $type) {
            AircraftType::query()->firstOrCreate(['name' => $type['name']], [...$type, 'is_active' => true]);
        }
    }
}
