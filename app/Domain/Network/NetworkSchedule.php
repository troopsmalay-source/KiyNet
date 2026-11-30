<?php

namespace App\Domain\Network;

use Illuminate\Console\Scheduling\Schedule;

class NetworkSchedule
{
    public function registerAccountingIngest(Schedule $schedule): void
    {
        if (config('network.radius.accounting_connection') !== null && config('network.radius.accounting_connection') !== '') {
            $schedule->command('network:ingest-accounting')->everyMinute()->withoutOverlapping();
        }
    }
}
