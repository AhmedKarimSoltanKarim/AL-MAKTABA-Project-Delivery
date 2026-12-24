<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use Illuminate\Support\Facades\Log;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // Requires the OS to call `php artisan schedule:run` every minute (see README).
        $schedule->command('library:sweep')
            ->hourly()
            // Lock expires after 10 minutes, so a killed run cannot block the sweep for the
            // framework default of 24 hours.
            ->withoutOverlapping(10)
            ->appendOutputTo(storage_path('logs/sweep.log'))
            ->onFailure(fn () => Log::error('library:sweep failed; see storage/logs/sweep.log.'));
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
