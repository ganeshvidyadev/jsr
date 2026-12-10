<?php

namespace App\Console\Commands;

use App\Services\NsopOperatorSyncService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

#[Signature('operators:sync-nsop {--path= : Custom path to the NSOP JSON dataset} {--verify : Mark synced operators as verified} {--dry-run : Preview add/update counts without modifying the database}')]
#[Description('Add or update all DGCA NSOP operators and their aircraft fleet from the extracted PDF dataset')]
class SyncNsopOperators extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(NsopOperatorSyncService $syncService): int
    {
        $path = $this->option('path');
        $verify = (bool) $this->option('verify');
        $dryRun = (bool) $this->option('dry-run');

        try {
            $summary = $syncService->sync(
                is_string($path) && $path !== '' ? $path : null,
                $verify,
                $dryRun,
            );
        } catch (Throwable $exception) {
            $this->error('NSOP sync failed: '.$exception->getMessage());

            return self::FAILURE;
        }

        $prefix = $summary['dry_run'] ? '[DRY RUN] ' : '';

        $this->info($prefix.'DGCA NSOP operators and fleet sync complete.');
        $this->table(
            ['Entity', 'Total Processed', 'Created', 'Updated'],
            [
                ['Operators', (string) $summary['total_operators'], (string) $summary['operators_created'], (string) $summary['operators_updated']],
                ['Aircraft Fleet', (string) $summary['total_aircraft'], (string) $summary['aircraft_created'], (string) $summary['aircraft_updated']],
                ['Aircraft Types', '-', (string) $summary['types_created'], '-'],
            ],
        );

        return self::SUCCESS;
    }
}
