<?php

namespace App\Services;

use App\Enums\AircraftStatus;
use App\Enums\OperatorStatus;
use App\Models\Aircraft;
use App\Models\AircraftCategory;
use App\Models\AircraftType;
use App\Models\Operator;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class NsopOperatorSyncService
{
    public const DEFAULT_DATA_PATH = 'database/seeders/data/nsop_operators_2026_10_31.json';

    /**
     * Exact normalized company names matched to existing seeded operator numbers when applicable.
     *
     * @var array<string, string>
     */
    private const LEGACY_OPERATOR_ALIASES = [
        'airchartersservices' => 'OP-AIR-CHARTER-SERVICES',
        'globalvectrahelicorp' => 'OP-GLOBAL-VECTRA',
        'heritageaviation' => 'OP-HERITAGE',
        'jetserveaviation' => 'OP-JET-SERVE',
        'ossairmanagement' => 'OP-OSS-AIR',
        'pawanhans' => 'OP-PAWAN-HANS',
    ];

    /**
     * Load and validate the JSON dataset from disk.
     *
     * @return array{
     *     source: string,
     *     updated_as_on: string,
     *     operator_count: int,
     *     aircraft_count: int,
     *     operators: list<array{
     *         s_no: int,
     *         operator_number_alias: ?string,
     *         company_name: string,
     *         address: string,
     *         city: string,
     *         state: string,
     *         contact_person: ?string,
     *         tel: string,
     *         fax: ?string,
     *         email: string,
     *         secondary_emails: list<string>,
     *         aop_no: string,
     *         valid_upto: string,
     *         declared_aircraft_count: int,
     *         fleet: list<array{
     *             aircraft_class: string,
     *             raw_model: string,
     *             registration_number: string,
     *             raw_seating: string
     *         }>
     *     }>
     * }
     */
    public function loadDataset(?string $path = null): array
    {
        $resolvedPath = $path ?: base_path(self::DEFAULT_DATA_PATH);

        if (! is_file($resolvedPath)) {
            throw new RuntimeException("NSOP dataset file not found: {$resolvedPath}");
        }

        $contents = file_get_contents($resolvedPath);
        if ($contents === false) {
            throw new RuntimeException("Unable to read NSOP dataset file: {$resolvedPath}");
        }

        $decoded = json_decode($contents, true);
        if (! is_array($decoded) || ! isset($decoded['operators']) || ! is_array($decoded['operators'])) {
            throw new RuntimeException("Invalid NSOP dataset JSON structure in: {$resolvedPath}");
        }

        return $decoded;
    }

    /**
     * Add or update all operators and their fleet aircraft from the dataset.
     *
     * @return array{
     *     operators_created: int,
     *     operators_updated: int,
     *     aircraft_created: int,
     *     aircraft_updated: int,
     *     types_created: int,
     *     total_operators: int,
     *     total_aircraft: int,
     *     dry_run: bool
     * }
     */
    public function sync(?string $path = null, bool $verify = false, bool $dryRun = false): array
    {
        $dataset = $this->loadDataset($path);
        $sourceLabel = (string) ($dataset['source'] ?? 'List of Non-Scheduled Operators (Updated as on 31.10.2026)');

        $summary = [
            'operators_created' => 0,
            'operators_updated' => 0,
            'aircraft_created' => 0,
            'aircraft_updated' => 0,
            'types_created' => 0,
            'total_operators' => count($dataset['operators']),
            'total_aircraft' => 0,
            'dry_run' => $dryRun,
        ];

        $runner = function () use ($dataset, $sourceLabel, $verify, $dryRun, &$summary): void {
            $categories = $this->ensureCategories($dryRun);
            $typeCache = [];

            foreach ($dataset['operators'] as $entry) {
                $operatorResult = $this->upsertOperator($entry, $sourceLabel, $verify, $dryRun);
                if ($operatorResult['created']) {
                    $summary['operators_created']++;
                } else {
                    $summary['operators_updated']++;
                }

                $operator = $operatorResult['operator'];

                foreach ($entry['fleet'] as $aircraftEntry) {
                    $summary['total_aircraft']++;
                    $spec = $this->resolveAircraftTypeSpec(
                        $aircraftEntry['aircraft_class'],
                        $aircraftEntry['raw_model'],
                    );

                    if (! isset($typeCache[$spec['name']])) {
                        $typeResult = $this->ensureAircraftType($spec, $categories, $dryRun);
                        $typeCache[$spec['name']] = $typeResult['type'];
                        if ($typeResult['created']) {
                            $summary['types_created']++;
                        }
                    }

                    $aircraftResult = $this->upsertAircraft(
                        $operator,
                        $typeCache[$spec['name']],
                        $entry,
                        $aircraftEntry,
                        $spec,
                        $sourceLabel,
                        $dryRun,
                    );

                    if ($aircraftResult['created']) {
                        $summary['aircraft_created']++;
                    } else {
                        $summary['aircraft_updated']++;
                    }
                }
            }
        };

        if ($dryRun) {
            $runner();
        } else {
            DB::transaction($runner);
        }

        return $summary;
    }

    /**
     * Resolve canonical AircraftType specification from PDF aircraft class and model string.
     *
     * @return array{
     *     name: string,
     *     category_slug: string,
     *     manufacturer: string,
     *     model: string,
     *     crew_capacity: int
     * }
     */
    public function resolveAircraftTypeSpec(string $aircraftClass, string $rawModel): array
    {
        $class = strtoupper(trim($aircraftClass));
        $normalized = (string) preg_replace('/[^A-Z0-9]+/', '', strtoupper($rawModel));

        if ($class === 'B') {
            if (str_contains($normalized, 'CAMERON')) {
                return [
                    'name' => 'Cameron Hot Air Balloon',
                    'category_slug' => 'hot-air-balloon',
                    'manufacturer' => 'Cameron Balloons',
                    'model' => 'A-Series Hot Air Balloon',
                    'crew_capacity' => 1,
                ];
            }

            return [
                'name' => 'Ultramagic Hot Air Balloon',
                'category_slug' => 'hot-air-balloon',
                'manufacturer' => 'Ultramagic',
                'model' => 'M / N / T-Series Hot Air Balloon',
                'crew_capacity' => 1,
            ];
        }

        if ($class === 'RW') {
            return $this->resolveRotaryWingSpec($normalized);
        }

        return $this->resolveFixedWingSpec($normalized);
    }

    /**
     * @return array{name: string, category_slug: string, manufacturer: string, model: string, crew_capacity: int}
     */
    private function resolveRotaryWingSpec(string $normalized): array
    {
        return match (true) {
            str_contains($normalized, 'R44') || str_contains($normalized, 'ROBINSON44') => [
                'name' => 'Robinson R44',
                'category_slug' => 'helicopter',
                'manufacturer' => 'Robinson Helicopter',
                'model' => 'R44 Raven II',
                'crew_capacity' => 1,
            ],
            str_contains($normalized, 'R66') => [
                'name' => 'Robinson R66',
                'category_slug' => 'helicopter',
                'manufacturer' => 'Robinson Helicopter',
                'model' => 'R66 Turbine',
                'crew_capacity' => 1,
            ],
            str_contains($normalized, 'A109SP') || str_contains($normalized, 'AW109SP') => [
                'name' => 'Leonardo AW109SP',
                'category_slug' => 'helicopter',
                'manufacturer' => 'Leonardo',
                'model' => 'AW109SP GrandNew',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, 'A109E') || str_contains($normalized, 'AGUSTA109E') => [
                'name' => 'Leonardo AW109E',
                'category_slug' => 'helicopter',
                'manufacturer' => 'Leonardo',
                'model' => 'A109E Power',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, 'A109S') || str_contains($normalized, '109S') => [
                'name' => 'Agusta A109S',
                'category_slug' => 'helicopter',
                'manufacturer' => 'Leonardo',
                'model' => 'A109S Grand',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, 'A119') || str_contains($normalized, 'KOALA') => [
                'name' => 'Leonardo AW119 Koala',
                'category_slug' => 'helicopter',
                'manufacturer' => 'Leonardo',
                'model' => 'AW119 Koala',
                'crew_capacity' => 1,
            ],
            str_contains($normalized, 'AW139') => [
                'name' => 'Leonardo AW139',
                'category_slug' => 'helicopter',
                'manufacturer' => 'Leonardo',
                'model' => 'AW139',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, 'AW169') => [
                'name' => 'Leonardo AW169',
                'category_slug' => 'helicopter',
                'manufacturer' => 'Leonardo',
                'model' => 'AW169',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, '206') => [
                'name' => 'Bell 206',
                'category_slug' => 'helicopter',
                'manufacturer' => 'Bell Textron',
                'model' => 'Bell 206L3 / 206L4',
                'crew_capacity' => 1,
            ],
            str_contains($normalized, '407') => [
                'name' => 'Bell 407',
                'category_slug' => 'helicopter',
                'manufacturer' => 'Bell Textron',
                'model' => 'Bell 407 / GX / GXP',
                'crew_capacity' => 1,
            ],
            str_contains($normalized, '412') => [
                'name' => 'Bell 412',
                'category_slug' => 'helicopter',
                'manufacturer' => 'Bell Textron',
                'model' => 'Bell 412 / EP / EPi',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, '427') => [
                'name' => 'Bell 427',
                'category_slug' => 'helicopter',
                'manufacturer' => 'Bell Textron',
                'model' => 'Bell 427',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, '429') => [
                'name' => 'Bell 429',
                'category_slug' => 'helicopter',
                'manufacturer' => 'Bell Textron',
                'model' => 'Bell 429 GlobalRanger',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, 'AS350') => [
                'name' => 'Airbus H125',
                'category_slug' => 'helicopter',
                'manufacturer' => 'Airbus Helicopters',
                'model' => 'AS350 B2 / B3 / B3e (H125)',
                'crew_capacity' => 1,
            ],
            str_contains($normalized, 'AS355') => [
                'name' => 'Airbus AS355',
                'category_slug' => 'helicopter',
                'manufacturer' => 'Airbus Helicopters',
                'model' => 'AS355 F1 / N Ecureuil 2',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, 'EC130') => [
                'name' => 'Airbus H130',
                'category_slug' => 'helicopter',
                'manufacturer' => 'Airbus Helicopters',
                'model' => 'EC130 B4 / T2 (H130)',
                'crew_capacity' => 1,
            ],
            str_contains($normalized, 'EC135') => [
                'name' => 'Airbus H135',
                'category_slug' => 'helicopter',
                'manufacturer' => 'Airbus Helicopters',
                'model' => 'EC135 P2+ / P3H / T3H (H135)',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, 'H145') || str_contains($normalized, 'BK117') => [
                'name' => 'Airbus H145',
                'category_slug' => 'helicopter',
                'manufacturer' => 'Airbus Helicopters',
                'model' => 'H145 / MBB-BK117 D-3',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, 'H160') => [
                'name' => 'Airbus H160',
                'category_slug' => 'helicopter',
                'manufacturer' => 'Airbus Helicopters',
                'model' => 'H160-B',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, '365') || str_contains($normalized, 'DAUPHIN') => [
                'name' => 'Airbus AS365 Dauphin',
                'category_slug' => 'helicopter',
                'manufacturer' => 'Airbus Helicopters',
                'model' => 'AS365 / SA365 N / N2 / N3 Dauphin 2',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, 'S76') => [
                'name' => 'Sikorsky S-76',
                'category_slug' => 'helicopter',
                'manufacturer' => 'Sikorsky',
                'model' => 'S-76C / C++ / D',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, 'MI172') => [
                'name' => 'Mil Mi-172',
                'category_slug' => 'helicopter',
                'manufacturer' => 'Mil / Russian Helicopters',
                'model' => 'Mi-172',
                'crew_capacity' => 3,
            ],
            str_contains($normalized, 'MI171') => [
                'name' => 'Mil Mi-171A2',
                'category_slug' => 'helicopter',
                'manufacturer' => 'Mil / Russian Helicopters',
                'model' => 'Mi-171A2',
                'crew_capacity' => 3,
            ],
            str_contains($normalized, 'DHRUV') || str_contains($normalized, 'ALH') => [
                'name' => 'HAL Dhruv',
                'category_slug' => 'helicopter',
                'manufacturer' => 'Hindustan Aeronautics Limited',
                'model' => 'ALH Dhruv',
                'crew_capacity' => 2,
            ],
            default => throw new RuntimeException("Unmapped rotary-wing aircraft model: {$normalized}"),
        };
    }

    /**
     * @return array{name: string, category_slug: string, manufacturer: string, model: string, crew_capacity: int}
     */
    private function resolveFixedWingSpec(string $normalized): array
    {
        return match (true) {
            str_contains($normalized, 'CESSNA172') || str_contains($normalized, 'CESSNAR172') => [
                'name' => 'Cessna 172 Skyhawk',
                'category_slug' => 'turboprop',
                'manufacturer' => 'Cessna',
                'model' => '172S / R172K',
                'crew_capacity' => 1,
            ],
            str_contains($normalized, '206H') => [
                'name' => 'Cessna 206 Stationair',
                'category_slug' => 'turboprop',
                'manufacturer' => 'Cessna',
                'model' => '206H / T206H',
                'crew_capacity' => 1,
            ],
            str_contains($normalized, '208B') || str_contains($normalized, 'CARAVAN') => [
                'name' => 'Cessna Caravan 208B',
                'category_slug' => 'turboprop',
                'manufacturer' => 'Cessna',
                'model' => '208B Grand Caravan',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, 'P2010') => [
                'name' => 'Tecnam P2010 TDI',
                'category_slug' => 'turboprop',
                'manufacturer' => 'Tecnam',
                'model' => 'P2010 TDI',
                'crew_capacity' => 1,
            ],
            str_contains($normalized, 'P2006T') => [
                'name' => 'Tecnam P2006T',
                'category_slug' => 'turboprop',
                'manufacturer' => 'Tecnam',
                'model' => 'P2006T',
                'crew_capacity' => 1,
            ],
            str_contains($normalized, 'P68') => [
                'name' => 'Partenavia P68',
                'category_slug' => 'turboprop',
                'manufacturer' => 'Vulcanair / Partenavia',
                'model' => 'P68C / P68 Observer-2',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, 'PA46') => [
                'name' => 'Piper PA-46 Malibu',
                'category_slug' => 'turboprop',
                'manufacturer' => 'Piper Aircraft',
                'model' => 'PA-46-350P Mirage',
                'crew_capacity' => 1,
            ],
            str_contains($normalized, 'STEMME') => [
                'name' => 'Stemme S6RT',
                'category_slug' => 'turboprop',
                'manufacturer' => 'Stemme',
                'model' => 'S6RT',
                'crew_capacity' => 1,
            ],
            str_contains($normalized, 'DO228') || str_contains($normalized, 'DORNIER') => [
                'name' => 'Dornier 228',
                'category_slug' => 'turboprop',
                'manufacturer' => 'Dornier / HAL',
                'model' => 'DO-228-201',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, 'DHC6') || str_contains($normalized, 'TWINOTTER') => [
                'name' => 'De Havilland Twin Otter',
                'category_slug' => 'turboprop',
                'manufacturer' => 'De Havilland Canada',
                'model' => 'DHC-6-300 Twin Otter',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, 'P180') || str_contains($normalized, 'AVANTI') => [
                'name' => 'Piaggio P-180 Avanti II',
                'category_slug' => 'turboprop',
                'manufacturer' => 'Piaggio Aerospace',
                'model' => 'P-180 Avanti II',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, 'PC12') => [
                'name' => 'Pilatus PC-12',
                'category_slug' => 'turboprop',
                'manufacturer' => 'Pilatus Aircraft',
                'model' => 'PC-12/45 / PC-12/47E',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, 'C90') => [
                'name' => 'Beechcraft King Air C90',
                'category_slug' => 'turboprop',
                'manufacturer' => 'Beechcraft',
                'model' => 'King Air C90A / C90B / C90GTi',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, 'B200') || str_contains($normalized, '200GT') || str_contains($normalized, 'SKAB200') => [
                'name' => 'Beechcraft King Air 200',
                'category_slug' => 'turboprop',
                'manufacturer' => 'Beechcraft',
                'model' => 'Super King Air B200 / B200GT / 250',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, 'B300') || str_contains($normalized, '300LW') => [
                'name' => 'King Air 350',
                'category_slug' => 'turboprop',
                'manufacturer' => 'Beechcraft',
                'model' => 'Super King Air B300 / 300LW',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, 'PC24') => [
                'name' => 'Pilatus PC-24',
                'category_slug' => 'light-jet',
                'manufacturer' => 'Pilatus Aircraft',
                'model' => 'PC-24',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, 'PREMIER1A') => [
                'name' => 'Beechcraft Premier 1A',
                'category_slug' => 'light-jet',
                'manufacturer' => 'Beechcraft / Hawker',
                'model' => 'Premier 1A (390)',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, 'PHENOM100') || str_contains($normalized, 'EMB500') => [
                'name' => 'Embraer Phenom 100',
                'category_slug' => 'light-jet',
                'manufacturer' => 'Embraer',
                'model' => 'EMB-500 Phenom 100 / 100E',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, 'CJ1') => [
                'name' => 'Cessna Citation CJ1+',
                'category_slug' => 'light-jet',
                'manufacturer' => 'Cessna',
                'model' => 'Citation CJ1+ (525)',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, 'CJ2') || str_contains($normalized, '525A') => [
                'name' => 'Cessna Citation CJ2+',
                'category_slug' => 'light-jet',
                'manufacturer' => 'Cessna',
                'model' => 'Citation 525A CJ2 / CJ2+',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, 'CITATIONII') && ! str_contains($normalized, 'III') => [
                'name' => 'Cessna Citation II',
                'category_slug' => 'light-jet',
                'manufacturer' => 'Cessna',
                'model' => 'Citation II (550)',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, 'HAWKER400') => [
                'name' => 'Hawker 400XP',
                'category_slug' => 'light-jet',
                'manufacturer' => 'Hawker Beechcraft',
                'model' => 'Hawker 400A XP',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, 'LEARJET40') => [
                'name' => 'Learjet 40XR',
                'category_slug' => 'light-jet',
                'manufacturer' => 'Bombardier',
                'model' => 'Learjet 40XR',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, 'LEARJET45') => [
                'name' => 'Learjet 45',
                'category_slug' => 'light-jet',
                'manufacturer' => 'Bombardier',
                'model' => 'Learjet 45 / 45XR',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, '560XLS') => [
                'name' => 'Citation XLS+',
                'category_slug' => 'midsize-jet',
                'manufacturer' => 'Cessna',
                'model' => 'Citation 560XLS+',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, '560XL') => [
                'name' => 'Cessna Citation 560 XL',
                'category_slug' => 'midsize-jet',
                'manufacturer' => 'Cessna',
                'model' => 'Citation 560XL / Excel',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, 'CITATIONIII') => [
                'name' => 'Cessna Citation III',
                'category_slug' => 'midsize-jet',
                'manufacturer' => 'Cessna',
                'model' => 'Citation III (650)',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, 'LEARJET60') => [
                'name' => 'Learjet 60',
                'category_slug' => 'midsize-jet',
                'manufacturer' => 'Bombardier',
                'model' => 'Learjet 60XR',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, 'HAWKER750') => [
                'name' => 'Hawker 750',
                'category_slug' => 'midsize-jet',
                'manufacturer' => 'Hawker Beechcraft',
                'model' => 'Hawker 750',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, 'HAWKER800') => [
                'name' => 'Hawker 800XP',
                'category_slug' => 'midsize-jet',
                'manufacturer' => 'Hawker Beechcraft',
                'model' => 'Hawker 800XP',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, 'HAWKER850') => [
                'name' => 'Hawker 850XP',
                'category_slug' => 'midsize-jet',
                'manufacturer' => 'Hawker Beechcraft',
                'model' => 'Hawker 850XP',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, 'HAWKER900') || str_contains($normalized, '900XP') => [
                'name' => 'Hawker 900XP',
                'category_slug' => 'midsize-jet',
                'manufacturer' => 'Hawker Beechcraft',
                'model' => 'Hawker 900XP',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, 'G150') => [
                'name' => 'Gulfstream G150',
                'category_slug' => 'midsize-jet',
                'manufacturer' => 'Gulfstream Aerospace',
                'model' => 'G150',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, 'G200') => [
                'name' => 'Gulfstream G200',
                'category_slug' => 'super-midsize-jet',
                'manufacturer' => 'Gulfstream Aerospace',
                'model' => 'G200',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, 'HAWKER4000') => [
                'name' => 'Hawker 4000',
                'category_slug' => 'super-midsize-jet',
                'manufacturer' => 'Hawker Beechcraft',
                'model' => 'Hawker 4000',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, 'CHALLENGER3500') || str_contains($normalized, 'BD1001A10') => [
                'name' => 'Challenger 3500',
                'category_slug' => 'super-midsize-jet',
                'manufacturer' => 'Bombardier',
                'model' => 'BD-100-1A10 Challenger 350/3500',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, 'CL600') || str_contains($normalized, 'CHALLENGER605') || str_contains($normalized, 'CHALLENGER650') => [
                'name' => str_contains($normalized, '650') ? 'Bombardier Challenger 650' : 'Bombardier Challenger 604/605',
                'category_slug' => 'large-jet',
                'manufacturer' => 'Bombardier',
                'model' => str_contains($normalized, '650') ? 'CL-600-2B16 Challenger 650' : 'CL-600-2B16 Challenger 604/605',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, 'LEGACY650') => [
                'name' => 'Embraer Legacy 650',
                'category_slug' => 'large-jet',
                'manufacturer' => 'Embraer',
                'model' => 'EMB-135BJ Legacy 650',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, 'LEGACY600') || str_contains($normalized, '135BJ') => [
                'name' => 'Embraer Legacy 600',
                'category_slug' => 'large-jet',
                'manufacturer' => 'Embraer',
                'model' => 'EMB-135BJ Legacy 600',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, 'FALCON2000LX') => [
                'name' => 'Dassault Falcon 2000 LX',
                'category_slug' => 'large-jet',
                'manufacturer' => 'Dassault Aviation',
                'model' => 'Falcon 2000LX',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, 'FALCON2000') => [
                'name' => 'Dassault Falcon 2000',
                'category_slug' => 'large-jet',
                'manufacturer' => 'Dassault Aviation',
                'model' => 'Falcon 2000 / 2000EX / EASy',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, 'FALCON900') => [
                'name' => 'Dassault Falcon 900EX',
                'category_slug' => 'large-jet',
                'manufacturer' => 'Dassault Aviation',
                'model' => 'Falcon 900EX',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, 'FALCON6X') => [
                'name' => 'Dassault Falcon 6X',
                'category_slug' => 'large-jet',
                'manufacturer' => 'Dassault Aviation',
                'model' => 'Falcon 6X',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, 'FALCON7X') => [
                'name' => 'Falcon 7X',
                'category_slug' => 'large-jet',
                'manufacturer' => 'Dassault Aviation',
                'model' => 'Falcon 7X (M 1000)',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, 'G550') || str_contains($normalized, 'GVSP') => [
                'name' => 'Gulfstream G550',
                'category_slug' => 'large-jet',
                'manufacturer' => 'Gulfstream Aerospace',
                'model' => 'GV-SP (G550)',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, 'GLOBAL5000') => [
                'name' => 'Bombardier Global 5000',
                'category_slug' => 'large-jet',
                'manufacturer' => 'Bombardier',
                'model' => 'Global 5000',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, 'GLOBAL5500') || str_contains($normalized, '1A11') => [
                'name' => 'Bombardier Global 5500',
                'category_slug' => 'large-jet',
                'manufacturer' => 'Bombardier',
                'model' => 'BD-700-1A11 Global 5500',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, 'GLOBAL6500') => [
                'name' => 'Bombardier Global 6500',
                'category_slug' => 'large-jet',
                'manufacturer' => 'Bombardier',
                'model' => 'Global 6500',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, 'GLOBAL7500') || str_contains($normalized, 'G7500') || str_contains($normalized, '2A12') => [
                'name' => 'Bombardier Global 7500',
                'category_slug' => 'large-jet',
                'manufacturer' => 'Bombardier',
                'model' => 'BD-700-2A12 Global 7500',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, 'GLOBAL6000') || str_contains($normalized, 'GLOBALEXPRESS') || str_contains($normalized, 'BD7001A10') => [
                'name' => 'Bombardier Global 6000',
                'category_slug' => 'large-jet',
                'manufacturer' => 'Bombardier',
                'model' => 'BD-700-1A10 Global Express / 6000',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, 'A319') => [
                'name' => 'Airbus A319',
                'category_slug' => 'chartered-airliner',
                'manufacturer' => 'Airbus',
                'model' => 'A319-115 CJ',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, 'A320') => [
                'name' => 'Airbus A320',
                'category_slug' => 'chartered-airliner',
                'manufacturer' => 'Airbus',
                'model' => 'A320-232',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, 'B737') => [
                'name' => 'Boeing 737',
                'category_slug' => 'chartered-airliner',
                'manufacturer' => 'Boeing',
                'model' => '737-800F / 737-9',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, '135ER') || str_contains($normalized, '135LR') => [
                'name' => 'Embraer ERJ-135',
                'category_slug' => 'chartered-airliner',
                'manufacturer' => 'Embraer',
                'model' => 'ERJ-135ER / LR',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, '170200') || str_contains($normalized, 'ERJ170') => [
                'name' => 'Embraer ERJ-170',
                'category_slug' => 'chartered-airliner',
                'manufacturer' => 'Embraer',
                'model' => 'ERJ 170-200 LR',
                'crew_capacity' => 2,
            ],
            str_contains($normalized, '190100') || str_contains($normalized, 'LINEAGE1000') => [
                'name' => 'Embraer E190',
                'category_slug' => 'chartered-airliner',
                'manufacturer' => 'Embraer',
                'model' => 'Embraer 190-100ECJ (Lineage 1000)',
                'crew_capacity' => 2,
            ],
            default => throw new RuntimeException("Unmapped fixed-wing aircraft model: {$normalized}"),
        };
    }

    /**
     * @return array<string, AircraftCategory>
     */
    private function ensureCategories(bool $dryRun): array
    {
        $definitions = [
            'helicopter' => ['name' => 'Helicopters', 'passenger_capacity' => '4 – 6', 'typical_range' => 'Up to ~400 miles', 'best_use' => 'Short hops, city-to-city transfers, and remote locations without runways.', 'popular_models' => 'Bell 407, Airbus H125, Leonardo AW109'],
            'light-jet' => ['name' => 'Light Jets', 'passenger_capacity' => '6 – 8', 'typical_range' => '~1,500 – 2,000 miles', 'best_use' => 'Quick regional trips (2–3 hours) with access to smaller airports.', 'popular_models' => 'Citation CJ3+, Phenom 300, Learjet 75'],
            'midsize-jet' => ['name' => 'Midsize Jets', 'passenger_capacity' => '8 – 9', 'typical_range' => '~2,000 – 3,000 miles', 'best_use' => 'Comfortable regional/cross-country flights (3–4 hours) with stand-up cabins.', 'popular_models' => 'Hawker 800XP, Citation XLS+, Learjet 60'],
            'super-midsize-jet' => ['name' => 'Super Midsize Jets', 'passenger_capacity' => '9 – 10', 'typical_range' => '~3,500 – 4,000 miles', 'best_use' => 'Coast-to-coast flights (5–6 hours) with spacious cabins and larger baggage holds.', 'popular_models' => 'Challenger 350, Citation Sovereign, Gulfstream G280'],
            'large-jet' => ['name' => 'Large / Heavy Jets', 'passenger_capacity' => '12 – 16', 'typical_range' => '~5,000 – 7,500+ miles', 'best_use' => 'Intercontinental, non-stop international flights with luxury amenities and flight attendants.', 'popular_models' => 'Gulfstream G650, Bombardier Global 6000, Falcon 7X'],
            'turboprop' => ['name' => 'Turboprop', 'passenger_capacity' => '6 – 19', 'typical_range' => '~1,000 – 1,800 miles', 'best_use' => 'Short-runway regional airfields and cost-efficient charter hops.', 'popular_models' => 'Beechcraft King Air 200, King Air 350, ATR 42, ATR 72'],
            'chartered-airliner' => ['name' => 'Chartered Airliners', 'passenger_capacity' => '50 – 180+', 'typical_range' => 'Variable (Regional to Global)', 'best_use' => 'Large group travel for corporate retreats, sports teams, or VIP events.', 'popular_models' => 'Embraer ERJ-145, Boeing 737, Airbus A319, Airbus A320'],
            'hot-air-balloon' => ['name' => 'Hot Air Balloons', 'passenger_capacity' => '4 – 24', 'typical_range' => 'Local sightseeing', 'best_use' => 'Adventure tourism and tethered/free-flight sightseeing.', 'popular_models' => 'Ultramagic N-Series, Ultramagic T210, Cameron A-Series'],
        ];

        $categories = [];
        foreach ($definitions as $slug => $attrs) {
            $existing = AircraftCategory::query()->where('slug', $slug)->first();
            if ($existing) {
                $categories[$slug] = $existing;

                continue;
            }

            if ($dryRun) {
                $categories[$slug] = new AircraftCategory([...$attrs, 'slug' => $slug, 'is_active' => true]);

                continue;
            }

            $categories[$slug] = AircraftCategory::query()->updateOrCreate(
                ['slug' => $slug],
                [...$attrs, 'is_active' => true],
            );
        }

        return $categories;
    }

    /**
     * @param  array{name: string, category_slug: string, manufacturer: string, model: string, crew_capacity: int}  $spec
     * @param  array<string, AircraftCategory>  $categories
     * @return array{type: AircraftType, created: bool}
     */
    private function ensureAircraftType(array $spec, array $categories, bool $dryRun): array
    {
        $existing = AircraftType::query()->where('name', $spec['name'])->first();
        $category = $categories[$spec['category_slug']];

        if ($existing) {
            if (! $dryRun) {
                $updates = [];
                if ($existing->aircraft_category_id === null && $category->id !== null) {
                    $updates['aircraft_category_id'] = $category->id;
                }
                if ($existing->manufacturer === null) {
                    $updates['manufacturer'] = $spec['manufacturer'];
                }
                if ($existing->model === null) {
                    $updates['model'] = $spec['model'];
                }
                if (! $existing->is_active) {
                    $updates['is_active'] = true;
                }
                if ($updates !== []) {
                    $existing->update($updates);
                }
            }

            return ['type' => $existing, 'created' => false];
        }

        if ($dryRun) {
            return [
                'type' => new AircraftType([
                    'aircraft_category_id' => $category->id,
                    'name' => $spec['name'],
                    'manufacturer' => $spec['manufacturer'],
                    'model' => $spec['model'],
                    'is_active' => true,
                ]),
                'created' => true,
            ];
        }

        $type = AircraftType::query()->create([
            'aircraft_category_id' => $category->id,
            'name' => $spec['name'],
            'manufacturer' => $spec['manufacturer'],
            'model' => $spec['model'],
            'is_active' => true,
        ]);

        return ['type' => $type, 'created' => true];
    }

    /**
     * @param  array{
     *     s_no: int,
     *     operator_number_alias: ?string,
     *     company_name: string,
     *     address: string,
     *     city: string,
     *     state: string,
     *     contact_person: ?string,
     *     tel: string,
     *     fax: ?string,
     *     email: string,
     *     secondary_emails: list<string>,
     *     aop_no: string,
     *     valid_upto: string,
     *     declared_aircraft_count: int,
     *     fleet: list<array<string, string>>
     * }  $entry
     * @return array{operator: Operator, created: bool}
     */
    private function upsertOperator(array $entry, string $sourceLabel, bool $verify, bool $dryRun): array
    {
        $operator = $this->findExistingOperator($entry);
        $created = $operator === null;

        $defaultOperatorNumber = $entry['operator_number_alias'] ?? sprintf('OP-NSOP-%03d', $entry['s_no']);
        $baseLocation = $entry['city'] !== '' && $entry['state'] !== ''
            ? $entry['city'].', '.$entry['state']
            : ($entry['city'] ?: $entry['state']);

        $regions = $this->buildOperatingRegions($entry['city'], $entry['state'], $operator?->operating_regions);
        $approvalDetails = $this->formatApprovalDetails($entry, $sourceLabel);
        $notes = $this->formatOperatorNotes($entry, $sourceLabel);

        $contactPerson = $entry['contact_person'] ?? 'Accountable Manager';
        if ($operator && $operator->contact_person !== '' && ! in_array(strtolower($operator->contact_person), ['charter desk', 'accountable manager'], true)) {
            $contactPerson = $operator->contact_person;
        }

        $payload = [
            'company_name' => $entry['company_name'],
            'legal_name' => $entry['company_name'],
            'contact_person' => $contactPerson,
            'phone' => substr(trim($entry['tel']), 0, 30),
            'email' => strtolower(trim($entry['email'])),
            'address' => $entry['address'],
            'city' => $entry['city'] !== '' ? $entry['city'] : null,
            'state' => $entry['state'] !== '' ? $entry['state'] : null,
            'country' => 'India',
            'base_location' => $baseLocation !== '' ? $baseLocation : null,
            'operating_regions' => $regions,
            'aviation_approval_details' => $approvalDetails,
            'notes' => $notes,
        ];

        if ($dryRun) {
            $model = $operator ?? new Operator;
            $model->fill($payload);

            return ['operator' => $model, 'created' => $created];
        }

        if ($created) {
            $status = $verify ? OperatorStatus::Verified : OperatorStatus::PendingVerification;
            $operator = Operator::query()->create([
                ...$payload,
                'operator_number' => $defaultOperatorNumber,
                'status' => $status,
                'verified_at' => $verify ? now() : null,
            ]);
            $operator->statusHistories()->create([
                'to_status' => $status->value,
                'notes' => "Imported from {$sourceLabel} (S.No. {$entry['s_no']}, AOP {$entry['aop_no']})",
            ]);

            return ['operator' => $operator, 'created' => true];
        }

        if ($operator->trashed()) {
            $operator->restore();
        }

        $operator->fill($payload);
        if ($verify && $operator->status !== OperatorStatus::Verified) {
            $fromStatus = $operator->status?->value;
            $operator->status = OperatorStatus::Verified;
            $operator->verified_at = $operator->verified_at ?? now();
            $operator->save();
            $operator->statusHistories()->create([
                'from_status' => $fromStatus,
                'to_status' => OperatorStatus::Verified->value,
                'notes' => "Verified via {$sourceLabel} sync (AOP {$entry['aop_no']})",
            ]);
        } else {
            $operator->save();
        }

        return ['operator' => $operator, 'created' => false];
    }

    /**
     * @param  array{
     *     s_no: int,
     *     operator_number_alias: ?string,
     *     company_name: string
     * }  $entry
     */
    private function findExistingOperator(array $entry): ?Operator
    {
        $candidateNumbers = array_values(array_filter([
            $entry['operator_number_alias'],
            sprintf('OP-NSOP-%03d', $entry['s_no']),
        ]));

        $byNumber = Operator::query()
            ->withTrashed()
            ->whereIn('operator_number', $candidateNumbers)
            ->first();
        if ($byNumber) {
            return $byNumber;
        }

        $targetNorm = $this->normalizeCompanyName($entry['company_name']);

        if (isset(self::LEGACY_OPERATOR_ALIASES[$targetNorm])) {
            $byAlias = Operator::query()
                ->withTrashed()
                ->where('operator_number', self::LEGACY_OPERATOR_ALIASES[$targetNorm])
                ->first();
            if ($byAlias) {
                return $byAlias;
            }
        }

        $candidates = Operator::query()
            ->withTrashed()
            ->get(['id', 'operator_number', 'company_name', 'legal_name']);

        foreach ($candidates as $candidate) {
            $companyNorm = $this->normalizeCompanyName((string) $candidate->company_name);
            $legalNorm = $this->normalizeCompanyName((string) ($candidate->legal_name ?? ''));
            if ($companyNorm === $targetNorm || ($legalNorm !== '' && $legalNorm === $targetNorm)) {
                return Operator::query()->withTrashed()->find($candidate->id);
            }
        }

        return null;
    }

    private function normalizeCompanyName(string $name): string
    {
        $clean = strtolower($name);
        $clean = preg_replace('/\b(private|pvt|limited|ltd|llp)\b\.?/', '', $clean) ?? $clean;

        return preg_replace('/[^a-z0-9]+/', '', $clean) ?? '';
    }

    /**
     * @param  array<int, string>|null  $existing
     * @return list<string>
     */
    private function buildOperatingRegions(string $city, string $state, ?array $existing): array
    {
        $regions = $existing ?? [];
        if ($state !== '') {
            $regions[] = $state;
        }
        if ($city !== '') {
            $regions[] = $city;
        }
        if (in_array($city, ['New Delhi', 'Gurugram', 'Noida', 'Jhajjar'], true) || $state === 'Delhi') {
            $regions[] = 'Delhi NCR';
        }
        $regions[] = 'India';

        return array_values(array_unique(array_filter(array_map('trim', $regions))));
    }

    /**
     * @param  array{
     *     s_no: int,
     *     aop_no: string,
     *     valid_upto: string,
     *     declared_aircraft_count: int,
     *     fax: ?string
     * }  $entry
     */
    private function formatApprovalDetails(array $entry, string $sourceLabel): string
    {
        $parts = [
            "DGCA NSOP S.No.: {$entry['s_no']}",
            "AOP No.: {$entry['aop_no']}",
            "Valid Upto: {$entry['valid_upto']}",
            "Approved Fleet Count: {$entry['declared_aircraft_count']}",
            "Source: {$sourceLabel}",
        ];

        return implode(' | ', $parts);
    }

    /**
     * @param  array{
     *     s_no: int,
     *     address: string,
     *     tel: string,
     *     fax: ?string,
     *     email: string,
     *     secondary_emails: list<string>,
     *     aop_no: string,
     *     valid_upto: string,
     *     declared_aircraft_count: int
     * }  $entry
     */
    private function formatOperatorNotes(array $entry, string $sourceLabel): string
    {
        $emails = array_values(array_filter([$entry['email'], ...$entry['secondary_emails']]));
        $faxText = $entry['fax'] ?: 'N/A';

        return implode("\n", [
            "Source: {$sourceLabel} (S.No. {$entry['s_no']})",
            "AOP No.: {$entry['aop_no']} | Valid Upto: {$entry['valid_upto']} | Fleet Count: {$entry['declared_aircraft_count']}",
            "Tel: {$entry['tel']} | Fax: {$faxText}",
            'Email(s): '.implode(', ', $emails),
            "Communication Address: {$entry['address']}",
        ]);
    }

    /**
     * @param  array{
     *     s_no: int,
     *     city: string,
     *     state: string,
     *     aop_no: string,
     *     valid_upto: string
     * }  $operatorEntry
     * @param  array{
     *     aircraft_class: string,
     *     raw_model: string,
     *     registration_number: string,
     *     raw_seating: string
     * }  $aircraftEntry
     * @param  array{name: string, category_slug: string, manufacturer: string, model: string, crew_capacity: int}  $spec
     * @return array{aircraft: Aircraft, created: bool}
     */
    private function upsertAircraft(
        Operator $operator,
        AircraftType $type,
        array $operatorEntry,
        array $aircraftEntry,
        array $spec,
        string $sourceLabel,
        bool $dryRun,
    ): array {
        $reg = strtoupper(trim($aircraftEntry['registration_number']));
        $existing = Aircraft::query()->withTrashed()->where('registration_number', $reg)->first();
        $created = $existing === null;

        $passengerCapacity = $this->parseSeatingCapacity($aircraftEntry['raw_seating']);
        $classLabel = match (strtoupper($aircraftEntry['aircraft_class'])) {
            'FW' => 'Fixed Wing (FW)',
            'RW' => 'Rotary Wing (RW)',
            'B' => 'Hot Air Balloon (B)',
            default => $aircraftEntry['aircraft_class'],
        };

        $baseLocation = $existing?->base_location ?: ($operatorEntry['city'] !== '' && $operatorEntry['state'] !== ''
            ? $operatorEntry['city'].', '.$operatorEntry['state']
            : ($operator->base_location ?: null));

        $description = implode(' | ', [
            "DGCA Class: {$classLabel}",
            "PDF Model: {$aircraftEntry['raw_model']}",
            "Seating / Role: {$aircraftEntry['raw_seating']}",
            "AOP No.: {$operatorEntry['aop_no']} (Valid Upto: {$operatorEntry['valid_upto']})",
            "Source: {$sourceLabel}",
        ]);

        $payload = [
            'operator_id' => $operator->id,
            'aircraft_type_id' => $type->id,
            'registration_number' => $reg,
            'passenger_capacity' => $passengerCapacity,
            'crew_capacity' => $existing?->crew_capacity ?: $spec['crew_capacity'],
            'base_location' => $baseLocation,
            'description' => $description,
        ];

        if ($dryRun) {
            $model = $existing ?? new Aircraft;
            $model->fill($payload);

            return ['aircraft' => $model, 'created' => $created];
        }

        if ($created) {
            $aircraft = Aircraft::query()->create([
                ...$payload,
                'status' => AircraftStatus::Active,
            ]);

            return ['aircraft' => $aircraft, 'created' => true];
        }

        if ($existing->trashed()) {
            $existing->restore();
        }

        $existing->fill($payload);
        if ($existing->status === null) {
            $existing->status = AircraftStatus::Active;
        }
        $existing->save();

        return ['aircraft' => $existing, 'created' => false];
    }

    private function parseSeatingCapacity(string $rawSeating): int
    {
        if (preg_match('/^\s*(\d+)/', $rawSeating, $matches) === 1) {
            return (int) $matches[1];
        }

        return 0;
    }
}
