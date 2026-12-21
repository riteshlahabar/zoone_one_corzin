<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\RefundRequest;
use App\Support\Money;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Refund request reads. The admin methods are unscoped (EnsureAdmin is the
 * guard); every seller method takes the store id and scopes to it, so another
 * store's request id resolves to nothing.
 */
interface RefundRequestRepositoryContract
{
    /** Every request, for the admin list. */
    public function adminQuery(): Builder;

    /** One store's requests only, for the seller list. */
    public function sellerQuery(int $sellerId): Builder;

    public function findForAdmin(int $id): ?RefundRequest;

    public function findForSeller(int $id, int $sellerId): ?RefundRequest;

    /**
     * Money sent back through the gateway in a window: cancelled orders and
     * bookings whole, returned products for what was paid for them.
     *
     * @return array{amount: Money, count: int}
     */
    public function onlineRefunds(?DateTimeInterface $from, ?DateTimeInterface $to): array;

    /** What approved requests of one order already sent back through the gateway. */
    public function sentBackOnOrder(int $orderId): Money;

    /** Requests waiting on an admin decision — the sidebar badge. */
    public function pendingCount(): int;

    /** What approving every waiting request now would give back; none of it is approved yet. */
    public function pendingFigure(): Money;

    /**
     * The requests that have waited longest, with their order, store and what
     * RefundRequest::refundFigure() reads.
     *
     * @return Collection<int, RefundRequest>
     */
    public function oldestPending(int $limit): Collection;
}
