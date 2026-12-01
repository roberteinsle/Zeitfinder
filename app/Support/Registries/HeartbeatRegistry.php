<?php

namespace App\Support\Registries;

use Closure;

/**
 * Small tasks that must run about once a minute (e.g. closing polls at their deadline).
 * Each module registers its own; App\Support\Heartbeat runs them.
 */
final class HeartbeatRegistry
{
    /** @var array<string, Closure(): int> */
    private array $tasks = [];

    /**
     * @param  Closure(): int  $task  returns the number of processed records
     */
    public function register(string $key, Closure $task): void
    {
        $this->tasks[$key] = $task;
    }

    /**
     * @return array<string, Closure(): int>
     */
    public function all(): array
    {
        return $this->tasks;
    }
}
