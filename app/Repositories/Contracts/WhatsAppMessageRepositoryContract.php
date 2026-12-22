<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\WhatsAppMessage;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * The WhatsApp outbox. Every status move is a guarded update (WHERE on the
 * status it expects), so two scheduler runs can never both own one row.
 */
interface WhatsAppMessageRepositoryContract
{
    /**
     * Writes one row unless its dedupe key is already there.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function queue(array $attributes, string $status = WhatsAppMessage::PENDING, ?string $error = null): void;

    /** Pending rows queued before the cutoff are dropped as stale. */
    public function markStale(CarbonInterface $queuedBefore): int;

    /** Rows left in 'sending' by a run that died: they may have gone, so 'unknown'. */
    public function releaseAbandoned(CarbonInterface $claimedBefore): int;

    /** @return list<int> ids due now, oldest first */
    public function dueIds(int $limit): array;

    /** The row queued under this key, if it is still waiting and due now. */
    public function dueIdFor(string $dedupeKey): ?int;

    /** Takes one due row for this run, or null when another run has it. */
    public function claim(int $id, string $token): ?WhatsAppMessage;

    public function finish(WhatsAppMessage $row, string $status, ?string $error = null): void;

    public function retryLater(WhatsAppMessage $row, CarbonInterface $availableAt, string $error): void;

    /** Admin's Send again: failed, unknown or stale back to pending. */
    public function requeue(int $id): bool;

    public function paginateLog(int $perPage, string $status = ''): LengthAwarePaginator;
}
