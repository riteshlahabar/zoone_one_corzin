<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\RefundRequestStatus;
use App\Models\RefundRequest;
use App\Repositories\Contracts\RefundRequestRepositoryContract;
use Illuminate\Database\Eloquent\Builder;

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
        return $this->withRequested(RefundRequest::query()->with(self::RELATIONS))->find($id);
    }

    public function findForSeller(int $id, int $sellerId): ?RefundRequest
    {
        return RefundRequest::query()
            ->where('seller_id', $sellerId)
            ->find($id);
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
        return $query->withSum('lines as requested_paise', 'amount_paise');
    }
}
