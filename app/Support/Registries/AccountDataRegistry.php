<?php

namespace App\Support\Registries;

use App\Models\User;
use Closure;

/**
 * Data that belongs to an account but lives in another module. When an account is deleted,
 * every module removes its own data; before that, the user sees what will be removed.
 */
final class AccountDataRegistry
{
    /** @var array<string, array{summary: Closure(User): list<string>, delete: Closure(User): int}> */
    private array $sources = [];

    /**
     * @param  Closure(User): list<string>  $summary  what will be deleted, in words; empty if there is nothing
     * @param  Closure(User): int  $delete  runs inside the deletion transaction, returns the number of deleted records
     */
    public function register(string $key, Closure $summary, Closure $delete): void
    {
        $this->sources[$key] = ['summary' => $summary, 'delete' => $delete];
    }

    /**
     * @return list<string>
     */
    public function summary(User $user): array
    {
        return array_merge(...array_values(array_map(fn (array $source) => ($source['summary'])($user), $this->sources)));
    }

    /**
     * @return array<string, int>
     */
    public function delete(User $user): array
    {
        return array_map(fn (array $source) => ($source['delete'])($user), $this->sources);
    }
}
