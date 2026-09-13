<?php

namespace App\Console\Commands;

use App\Services\FlightDeliveryService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('flights:deliver-emails {--limit=50}')]
#[Description('Deliver pending brokerage emails and retry failed deliveries')]
class DeliverFlightEmails extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(FlightDeliveryService $deliveries): int
    {
        $this->info('Delivered '.$deliveries->deliverPending(max(1, min(500, (int) $this->option('limit')))).' emails.');

        return self::SUCCESS;
    }
}
