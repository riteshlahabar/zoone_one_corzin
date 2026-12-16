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
use Illuminate\Database\Query\JoinClause;

final class RefundRequestRepository implements RefundRequestRepositoryContract
{
    private const RELATIONS = ['order', 'customer', 'seller', 'decidedBy', 'lines.orderLine'];

    public function adminQuery(): Builder
    {
        return $this->withRequested(RefundRequest::query()->with(self::RELATIONS));
    }

    public function sellerQuery(int $sellerId): Builder
    {
        return $this->withRequested(RefundRequest::query()
            ->with(['order', 'customer', 'lines.orderLine'])
            ->where('seller_id', $sellerId));
    }

    public function findForAdmin(int $id): ?RefundRequest
    {
        return $this->withRequested(RefundRequest::query()->with([...self::RELATIONS, 'order.lines']))->find($id);
    }

    public function findForSeller(int $id, int $sellerId): ?RefundRequest
    {
        return RefundRequest::query()
            ->where('seller_id', $sellerId)
            ->find($id);
    }

    public function onlineRefunds(?DateTimeInterface $from, ?DateTimeInterface $to): array
    {
        // A payment still Paid with refunded_at set was refunded for some products only.
        $row = Payment::query()
            ->leftJoin('refund_requests', fn (JoinClause $join) => $join
                ->on('refund_requests.order_id', '=', 'payments.order_id')
                ->where('refund_requests.status', RefundRequestStatus::Approved->value))
            ->whereNotNull('payments.refunded_at')
            ->when($from !== null, fn (Builder $q) => $q->where('payments.refunded_at', '>=', $from))
            ->when($to !== null, fn (Builder $q) => $q->where('payments.refunded_at', '<=', $to))
            ->toBase()
            ->selectRaw('COUNT(*) as refunds')
            ->selectRaw('ROUND(COALESCE(SUM(CASE WHEN payments.status = ? THEN payments.amount ELSE refund_requests.approved_amount END), 0) * 100) as paise', [PaymentStatus::Refunded->value])
            ->first();

        return ['amount' => Money::fromPaise((int) $row->paise), 'count' => (int) $row->refunds];
    }

    public function pendingCount(): int
    {
        return RefundRequest::query()
            ->where('status', RefundRequestStatus::Pending->value)
            ->count();
    }

    /** requested_paise = sum of the selected lines' snapshots (null: no lines). */
    private function withRequested(Builder $query): Builder
    {
        return $query->withSum('lines as requested_rupees', 'amount');
    }
}
