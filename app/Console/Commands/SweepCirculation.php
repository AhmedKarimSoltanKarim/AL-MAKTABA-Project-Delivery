<?php

namespace App\Console\Commands;

use App\Services\CirculationService;
use Illuminate\Console\Command;

class SweepCirculation extends Command
{
    /**
     * @var string
     */
    protected $signature = 'library:sweep';

    /**
     * @var string
     */
    protected $description = 'Flag overdue loans and expire stale reservation holds';

    public function handle(CirculationService $circulation): int
    {
        $overdue = $circulation->markOverdueLoans();
        $expired = $circulation->expireReservations();

        $this->info("Overdue loans flagged: {$overdue}. Reservations expired: {$expired}.");

        return self::SUCCESS;
    }
}
