<?php

namespace App\Console\Commands;

use App\Support\Heartbeat;
use Illuminate\Console\Command;

class HeartbeatCommand extends Command
{
    protected $signature = 'zeitfinder:heartbeat';

    protected $description = 'Run the minute tasks now (close polls at their deadline, send due results mails)';

    public function handle(Heartbeat $heartbeat): int
    {
        foreach ($heartbeat->run() as $task => $count) {
            $this->line("{$task}: {$count}");
        }

        return self::SUCCESS;
    }
}
