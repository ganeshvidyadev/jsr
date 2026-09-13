<?php

namespace Database\Seeders;

use App\Models\AircraftCategory;
use App\Models\AircraftType;
use Illuminate\Database\Seeder;

class AircraftCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            ['name' => 'Helicopter', 'slug' => 'helicopter'],
            ['name' => 'Light Jet', 'slug' => 'light-jet'],
            ['name' => 'Midsize Jet', 'slug' => 'midsize-jet'],
            ['name' => 'Super Midsize Jet', 'slug' => 'super-midsize-jet'],
            ['name' => 'Large Jet', 'slug' => 'large-jet'],
            ['name' => 'Turboprop', 'slug' => 'turboprop'],
            ['name' => 'Chartered Airliner', 'slug' => 'chartered-airliner'],
        ];

        foreach ($categories as $category) {
            AircraftCategory::query()->updateOrCreate(['slug' => $category['slug']], [...$category, 'is_active' => true]);
        }

        $helicopter = AircraftCategory::query()->where('slug', 'helicopter')->firstOrFail();
        AircraftType::query()->whereIn('name', ['Light Single Engine', 'Light Twin Engine', 'Medium Twin Engine', 'Heavy Twin Engine'])->update(['aircraft_category_id' => $helicopter->id]);
    }
}
