<?php

namespace Tests\Feature;

use App\Enums\AircraftStatus;
use App\Enums\OperatorStatus;
use App\Models\Aircraft;
use App\Models\AircraftCategory;
use App\Models\Operator;
use App\Services\NsopOperatorSyncService;
use Database\Seeders\AircraftCatalogSeeder;
use Database\Seeders\AircraftCategorySeeder;
use Database\Seeders\DelhiNcrOperatorSeeder;
use Database\Seeders\NsopOperatorSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NsopOperatorSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_nsop_dataset_is_complete_and_all_models_map_cleanly(): void
    {
        $service = app(NsopOperatorSyncService::class);
        $dataset = $service->loadDataset();

        $this->assertSame(142, count($dataset['operators']));
        $this->assertSame(471, $dataset['aircraft_count']);

        $seenRegs = [];
        foreach ($dataset['operators'] as $index => $operator) {
            $this->assertSame($index + 1, $operator['s_no']);
            $this->assertCount($operator['declared_aircraft_count'], $operator['fleet']);
            $this->assertNotFalse(filter_var($operator['email'], FILTER_VALIDATE_EMAIL));
            $this->assertLessThanOrEqual(30, strlen($operator['tel']));

            foreach ($operator['fleet'] as $aircraft) {
                $reg = $aircraft['registration_number'];
                $this->assertArrayNotHasKey($reg, $seenRegs);
                $seenRegs[$reg] = true;

                $spec = $service->resolveAircraftTypeSpec($aircraft['aircraft_class'], $aircraft['raw_model']);
                $this->assertNotEmpty($spec['name']);
                $this->assertNotEmpty($spec['category_slug']);
            }
        }

        $this->assertCount(471, $seenRegs);
    }

    public function test_sync_command_adds_and_updates_all_operators_and_fleet_idempotently(): void
    {
        $this->seed(AircraftCategorySeeder::class);
        $this->seed(AircraftCatalogSeeder::class);
        $this->seed(DelhiNcrOperatorSeeder::class);

        $this->artisan('operators:sync-nsop')
            ->assertSuccessful();

        // 10 seeded Delhi NCR operators: 6 match PDF records (updated in place), 4 remain non-PDF + 136 new PDF = 146
        $this->assertSame(146, Operator::query()->count());
        $this->assertSame(471, Aircraft::query()->count());

        // Existing Delhi NCR operators updated in place with full fleet
        $pawanHans = Operator::query()->where('operator_number', 'OP-PAWAN-HANS')->firstOrFail();
        $this->assertSame('Pawan Hans Ltd.', $pawanHans->company_name);
        $this->assertSame('jitendra.negi@pawanhans.co.in', $pawanHans->email);
        $this->assertSame('Noida', $pawanHans->city);
        $this->assertSame('Uttar Pradesh', $pawanHans->state);
        $this->assertStringContainsString('# 02/1998', (string) $pawanHans->aviation_approval_details);
        $this->assertSame(36, $pawanHans->aircraft()->count());

        $globalVectra = Operator::query()->where('operator_number', 'OP-GLOBAL-VECTRA')->firstOrFail();
        $this->assertSame(25, $globalVectra->aircraft()->count());

        $jetServe = Operator::query()->where('operator_number', 'OP-JET-SERVE')->firstOrFail();
        $this->assertSame(10, $jetServe->aircraft()->count());

        $airCharter = Operator::query()->where('operator_number', 'OP-AIR-CHARTER-SERVICES')->firstOrFail();
        $this->assertSame(11, $airCharter->aircraft()->count());

        // Operators sharing an email address are kept distinct and not overwritten
        $this->assertSame(2, Operator::query()->where('email', 'alekh.jain@irmltd.co.in')->count());
        $this->assertSame(2, Operator::query()->where('email', 'julian.dsouza@adani.com')->count());
        $this->assertSame(2, Operator::query()->where('email', 'am@flykings.com')->count());

        // Special seating/role cases and categories
        $cargoJet = Aircraft::query()->where('registration_number', 'VT-AFO')->firstOrFail();
        $this->assertSame(0, $cargoJet->passenger_capacity);
        $this->assertSame(AircraftStatus::Active, $cargoJet->status);
        $this->assertStringContainsString('Cargo', (string) $cargoJet->description);

        $aerialWorkPlane = Aircraft::query()->where('registration_number', 'VT-CNS')->firstOrFail();
        $this->assertSame(7, $aerialWorkPlane->passenger_capacity);
        $this->assertStringContainsString('7/Aerial Work', (string) $aerialWorkPlane->description);

        $largeAirliner = Aircraft::query()->where('registration_number', 'VT-JMR')->firstOrFail();
        $this->assertSame(60, $largeAirliner->passenger_capacity);

        $balloon = Aircraft::query()->where('registration_number', 'VT-FLO')->firstOrFail();
        $this->assertSame(24, $balloon->passenger_capacity);
        $this->assertSame('hot-air-balloon', $balloon->type->category->slug);
        $this->assertTrue(AircraftCategory::query()->where('slug', 'hot-air-balloon')->exists());

        // Re-running updates all 142 operators and 471 aircraft without duplicating anything
        $this->artisan('operators:sync-nsop')
            ->assertSuccessful();

        $this->assertSame(146, Operator::query()->count());
        $this->assertSame(471, Aircraft::query()->count());
    }

    public function test_dry_run_does_not_write_to_database_and_verify_flag_marks_operators_verified(): void
    {
        $this->artisan('operators:sync-nsop', ['--dry-run' => true])
            ->assertSuccessful();

        $this->assertSame(0, Operator::query()->count());
        $this->assertSame(0, Aircraft::query()->count());

        $this->artisan('operators:sync-nsop', ['--verify' => true])
            ->assertSuccessful();

        $this->assertSame(142, Operator::query()->where('status', OperatorStatus::Verified->value)->count());
    }

    public function test_nsop_operator_seeder_runs_cleanly(): void
    {
        $this->seed(NsopOperatorSeeder::class);

        $this->assertSame(142, Operator::query()->count());
        $this->assertSame(471, Aircraft::query()->count());
    }
}
