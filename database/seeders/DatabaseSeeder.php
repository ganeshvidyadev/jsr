<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(RolePermissionSeeder::class);
        $this->call(StateSeeder::class);
        $this->call(CitySeeder::class);
        $this->call(HelipadSeeder::class);
        $this->call(MasterDataSeeder::class);
        $this->call(AircraftCategorySeeder::class);
        $this->call(AircraftCatalogSeeder::class);
        $this->call(CharterTypeSeeder::class);
        $this->call(AviationServiceSeeder::class);
        $this->call(DelhiNcrOperatorSeeder::class);
        $this->call(DemoFleetSeeder::class);
        $this->call(CommunicationTemplateSeeder::class);
    }
}
