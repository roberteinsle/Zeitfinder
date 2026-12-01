<?php

namespace App\Support;

use App\Support\Registries\HeartbeatRegistry;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Runs the registered heartbeat tasks about once a minute. Like the daily clean-up there is
 * no scheduler container: the container health check (/up, every 30 seconds) triggers it.
 */
final class Heartbeat
{
    private const LOCK = 'heartbeat:ran';

    public function __construct(private readonly HeartbeatRegistry $registry) {}

    /** Never throws: a failing task must not turn the health check red. */
    public function runIfDue(): void
    {
        try {
            if (Cache::add(self::LOCK, true, now()->addMinute())) {
                defer(fn () => $this->run())->always();
            }
        } catch (Throwable $e) {
            report($e);
        }
    }

    /**
     * @return array<string, int> processed records per task
     */
    public function run(): array
    {
        $done = [];
        foreach ($this->registry->all() as $key => $task) {
            try {
                $done[$key] = $task();
            } catch (Throwable $e) {
                report($e);
            }
        }

        // Only log when something happened; the heartbeat runs every minute.
        if (array_filter($done) !== []) {
            Log::info('Heartbeat finished.', $done);
        }

        return $done;
    }
}
