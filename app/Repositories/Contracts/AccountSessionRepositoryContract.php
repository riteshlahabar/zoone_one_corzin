<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use Illuminate\Support\Collection;

/**
 * The signed-in devices of one account, read from the `sessions` table.
 *
 * Only the database session driver writes that table. On any other driver
 * isTracked() is false, the list is empty, and the Security screen says so
 * rather than claiming the account has no other sessions.
 */
interface AccountSessionRepositoryContract
{
    public function isTracked(): bool;

    /**
     * Newest activity first.
     *
     * @return Collection<int, object{id: string, ip_address: ?string, user_agent: ?string, last_activity: int}>
     */
    public function forUser(int $userId): Collection;

    /** Deletes every session row of this user except the one given. */
    public function deleteOthers(int $userId, string $keepSessionId): int;
}
