<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\PaymentStatus;
use App\Enums\RefundRequestStatus;
use App\Models\Payment;
use App\Models\RefundRequest;
use App\Repositories\Contracts\RefundRequestRepositoryContract;
use App\Support\Money;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class RefundRequestRepository implements RefundRequestRepositoryContract
{
    /** What RefundQuote reads, for the amount of a pending request. */
    private const QUOTED = ['order.lines', 'order.refundRequests.lines'];

    private const RELATIONS = [...self::QUOTED, 'customer', 'seller', 'decidedBy', 'lines.orderLine'];

    public function adminQuery(): Builder
    {
        return $this->withRequested(RefundRequest::query()->with(self::RELATIONS));
    }

    public function sellerQuery(int $sellerId): Builder
    {
        return $this->withRequested(RefundRequest::query()
            ->with([...self::QUOTED, 'customer', 'lines.orderLine'])
            ->where('seller_id', $sellerId));
    }

    public function findForAdmin(int $id): ?RefundRequest
    {
        return $this->withRequested(RefundRequest::query()->with([...self::RELATIONS, 'order.refundRequests.lines.orderLine']))->find($id);
    }

    public function findForSeller(int $id, int $sellerId): ?RefundRequest
    {
        return RefundRequest::query()
            ->where('seller_id', $sellerId)
            ->find($id);
    }

    public function onlineRefunds(?DateTimeInterface $from, ?DateTimeInterface $to): array
    {
        $inWindow = fn (Builder $query): Builder => $query->whereNotNull('refunded_at')
            ->when($from !== null, fn (Builder $q) => $q->where('refunded_at', '>=', $from))
            ->when($to !== null, fn (Builder $q) => $q->where('refunded_at', '<=', $to));

        // Each product refund on its own date, then payments sent back whole with no request.
        $products = $inWindow($this->sentBack());
        $whole = $inWindow(Payment::query()->where('status', PaymentStatus::Refunded->value))
            ->where(fn (Builder $q) => $q->whereNull('order_id')->orWhereNotIn('order_id', $this->sentBack()->select('order_id')));

        return [
            'amount' => Money::fromDecimal((clone $products)->sum('approved_amount') ?? 0)->add(Money::fromDecimal((clone $whole)->sum('amount') ?? 0)),
            'count' => $products->count() + $whole->count(),
        ];
    }

    public function sentBackOnOrder(int $orderId): Money
    {
        return Money::fromDecimal($this->sentBack()->where('order_id', $orderId)->sum('approved_amount') ?? 0);
    }

    /** Approved requests whose money went through the gateway. */
    private function sentBack(): Builder
    {
        return RefundRequest::query()->where('status', RefundRequestStatus::Approved->value)->whereNotNull('refunded_at');
    }

    public function pendingCount(): int
    {
        return $this->pending()->count();
    }

    public function pendingFigure(): Money
    {
        // Worked out per request (RefundQuote), so read in batches, not summed in SQL.
        return Money::fromPaise((int) $this->withRequested($this->pending()->with([...self::QUOTED, 'lines']))
            ->lazyById(200)
            ->sum(fn (RefundRequest $request): int => (int) $request->refund_figure_paise));
    }

    public function oldestPending(int $limit): Collection
    {
        return $this->withRequested($this->pending()->with([...self::QUOTED, 'lines', 'seller:id,seller_account_id,is_published,store_name']))
            ->oldest('created_at')
            ->oldest('id')
            ->limit($limit)
            ->get();
    }

    private function pending(): Builder
    {
        return RefundRequest::query()->where('status', RefundRequestStatus::Pending->value);
    }

    /** requested_paise = sum of the selected lines' snapshots (null: no lines). */
    private function withRequested(Builder $query): Builder
    {
        return $query->withSum('lines as requested_rupees', 'amount');
    }
}
