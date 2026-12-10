<?php

namespace Database\Seeders;

use App\Services\NsopOperatorSyncService;
use Illuminate\Database\Seeder;

class NsopOperatorSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app(NsopOperatorSyncService::class)->sync();
    }
}
