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
            [
                'name' => 'Helicopters',
                'slug' => 'helicopter',
                'passenger_capacity' => '4 – 6',
                'typical_range' => 'Up to ~400 miles',
                'best_use' => 'Short hops, city-to-city transfers, and remote locations without runways.',
                'popular_models' => 'Bell 407, Airbus H125, Leonardo AW109',
            ],
            [
                'name' => 'Light Jets',
                'slug' => 'light-jet',
                'passenger_capacity' => '6 – 8',
                'typical_range' => '~1,500 – 2,000 miles',
                'best_use' => 'Quick regional trips (2–3 hours) with access to smaller airports.',
                'popular_models' => 'Citation CJ3+, Phenom 300, Learjet 75',
            ],
            [
                'name' => 'Midsize Jets',
                'slug' => 'midsize-jet',
                'passenger_capacity' => '8 – 9',
                'typical_range' => '~2,000 – 3,000 miles',
                'best_use' => 'Comfortable regional/cross-country flights (3–4 hours) with stand-up cabins.',
                'popular_models' => 'Hawker 800XP, Citation XLS+, Learjet 60',
            ],
            [
                'name' => 'Super Midsize Jets',
                'slug' => 'super-midsize-jet',
                'passenger_capacity' => '9 – 10',
                'typical_range' => '~3,500 – 4,000 miles',
                'best_use' => 'Coast-to-coast flights (5–6 hours) with spacious cabins and larger baggage holds.',
                'popular_models' => 'Challenger 350, Citation Sovereign, Gulfstream G280',
            ],
            [
                'name' => 'Large / Heavy Jets',
                'slug' => 'large-jet',
                'passenger_capacity' => '12 – 16',
                'typical_range' => '~5,000 – 7,500+ miles',
                'best_use' => 'Intercontinental, non-stop international flights with luxury amenities and flight attendants.',
                'popular_models' => 'Gulfstream G650, Bombardier Global 6000, Falcon 7X',
            ],
            [
                'name' => 'Turboprop',
                'slug' => 'turboprop',
                'passenger_capacity' => '6 – 19',
                'typical_range' => '~1,000 – 1,800 miles',
                'best_use' => 'Short-runway regional airfields and cost-efficient charter hops.',
                'popular_models' => 'Beechcraft King Air 200, King Air 350, ATR 42, ATR 72',
            ],
            [
                'name' => 'Chartered Airliners',
                'slug' => 'chartered-airliner',
                'passenger_capacity' => '50 – 180+',
                'typical_range' => 'Variable (Regional to Global)',
                'best_use' => 'Large group travel for corporate retreats, sports teams, or VIP events.',
                'popular_models' => 'Embraer ERJ-145, Boeing 737, Airbus A319, Airbus A320',
            ],
        ];

        foreach ($categories as $category) {
            AircraftCategory::query()->updateOrCreate(['slug' => $category['slug']], [...$category, 'is_active' => true]);
        }

        $helicopter = AircraftCategory::query()->where('slug', 'helicopter')->firstOrFail();
        AircraftType::query()->whereIn('name', ['Light Single Engine', 'Light Twin Engine', 'Medium Twin Engine', 'Heavy Twin Engine'])->update(['aircraft_category_id' => $helicopter->id]);
    }
}
