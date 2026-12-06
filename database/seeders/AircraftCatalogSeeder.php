<?php

namespace Database\Seeders;

use App\Models\AircraftCategory;
use App\Models\AircraftType;
use Illuminate\Database\Seeder;

class AircraftCatalogSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (AircraftCategory::query()->doesntExist()) {
            $this->call(AircraftCategorySeeder::class);
        }

        $catalog = [
            'helicopter' => ['Robinson R44', 'Airbus H125', 'Airbus H130', 'Agusta A109S', 'Leonardo AW109', 'Bell 206', 'Bell 407', 'Sikorsky S-76'],
            'light-jet' => ['Citation CJ3+', 'Cessna Citation CJ2+', 'Citation XLS', 'Phenom 300', 'Learjet 45', 'Learjet 75'],
            'midsize-jet' => ['Cessna Citation 560 XL', 'Citation XLS+', 'Learjet 60', 'Hawker 800XP', 'Gulfstream G150'],
            'super-midsize-jet' => ['Gulfstream G280', 'Challenger 350', 'Citation Sovereign', 'Falcon 50', 'Citation Longitude'],
            'large-jet' => ['Gulfstream G650', 'Bombardier Global 6000', 'Falcon 7X', 'Dassault Falcon 2000 LX', 'Dassault Falcon 6X', 'Gulfstream G550', 'Global 6000'],
            'turboprop' => ['Beechcraft King Air 200', 'King Air 350', 'ATR 42', 'ATR 72'],
            'chartered-airliner' => ['Embraer ERJ-145', 'Airbus A319', 'Airbus A320', 'Boeing 737', 'Embraer E190'],
        ];

        foreach ($catalog as $slug => $models) {
            $category = AircraftCategory::query()->where('slug', $slug)->firstOrFail();
            foreach ($models as $name) {
                AircraftType::query()->updateOrCreate(
                    ['name' => $name],
                    ['aircraft_category_id' => $category->id, 'is_active' => true],
                );
            }
        }
    }
}
