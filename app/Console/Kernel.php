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
        $interval = max(5, (int) config('services.groq.analysis_interval', 60));
        if ($interval >= 60) {
            $schedule->command('pmo:analyze')->hourly();
        } else {
            $schedule->command('pmo:analyze')->cron('*/'.$interval.' * * * *');
        }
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
