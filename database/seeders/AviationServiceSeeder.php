<?php

namespace Database\Seeders;

use App\Models\AviationService;
use Illuminate\Database\Seeder;

class AviationServiceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (['Point-to-point charter', 'Airport transfer', 'Wedding charter', 'Corporate charter', 'Religious tour', 'Medical evacuation', 'Aerial survey', 'Film shooting', 'Flower dropping', 'Tourism and sightseeing'] as $name) {
            AviationService::query()->firstOrCreate(['name' => $name], ['is_active' => true]);
        }
    }
}
