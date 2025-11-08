<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // Generate weekly productivity reports every Monday at 9 AM
        $schedule->command('reports:generate-productivity --period=weekly')
                 ->weeklyOn(1, '09:00')
                 ->withoutOverlapping();

        // Generate monthly productivity reports on the 1st of each month at 9 AM
        $schedule->command('reports:generate-productivity --period=monthly --email')
                 ->monthlyOn(1, '09:00')
                 ->withoutOverlapping();
    }

    /**
     * Register the commands for the application.
     */
    protected $commands = [
        Commands\GenerateProductivityReports::class,
    ];
}