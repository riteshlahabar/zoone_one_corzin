<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Repositories\Contracts\AccountSessionRepositoryContract;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The query builder over Laravel's own `sessions` table. There is no model:
 * the framework owns the table's shape, and a model would invite writes this
 * app has no business making beyond deleting a user's other rows.
 */
final class AccountSessionRepository implements AccountSessionRepositoryContract
{
    public function isTracked(): bool
    {
        return config('session.driver') === 'database';
    }

    public function forUser(int $userId): Collection
    {
        if (! $this->isTracked()) {
            return collect();
        }

        return $this->table()
            ->where('user_id', $userId)
            ->orderByDesc('last_activity')
            ->get(['id', 'ip_address', 'user_agent', 'last_activity']);
    }

    public function deleteOthers(int $userId, string $keepSessionId): int
    {
        if (! $this->isTracked()) {
            return 0;
        }

        return $this->table()
            ->where('user_id', $userId)
            ->where('id', '!=', $keepSessionId)
            ->delete();
    }

    private function table(): Builder
    {
        return DB::connection(config('session.connection'))
            ->table((string) config('session.table', 'sessions'));
    }
}
