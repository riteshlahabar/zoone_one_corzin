<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\LedgerDirection;
use App\Enums\LedgerEntryType;
use App\Enums\LedgerHoldStatus;
use App\Enums\RefundRequestStatus;
use App\Models\SellerLedgerEntry;
use App\Repositories\Contracts\SellerLedgerRepositoryContract;
use App\Support\Money;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;

final class SellerLedgerRepository implements SellerLedgerRepositoryContract
{
    public function queryForSeller(int $sellerId): Builder
    {
        return SellerLedgerEntry::query()
            ->where('seller_id', $sellerId)
            ->with(['order:id,order_number', 'refundRequest.order:id,order_number', 'booking:id,reference']);
    }

    public function query(): Builder
    {
        return SellerLedgerEntry::query()
            ->with(['seller:id,seller_account_id,is_published,store_name', 'order:id,order_number', 'refundRequest.order:id,order_number', 'booking:id,reference', 'createdBy:id,name']);
    }

    public function balance(int $sellerId): Money
    {
        $credits = Money::fromDecimal(SellerLedgerEntry::query()
            ->where('seller_id', $sellerId)
            ->where('direction', LedgerDirection::Credit->value)
            ->sum('amount') ?? 0);

        $debits = Money::fromDecimal(SellerLedgerEntry::query()
            ->where('seller_id', $sellerId)
            ->where('direction', LedgerDirection::Debit->value)
            ->sum('amount') ?? 0);

        return $credits->subtract($debits);
    }

    public function onHold(int $sellerId): Money
    {
        $held = fn (): Builder => SellerLedgerEntry::query()
            ->where('seller_id', $sellerId)
            ->where('direction', LedgerDirection::Credit->value)
            ->where('hold_status', LedgerHoldStatus::OnHold->value);

        // Products of those same orders already refunded are no longer held.
        $refunded = SellerLedgerEntry::query()
            ->where('seller_id', $sellerId)
            ->where('type', LedgerEntryType::Refund->value)
            ->where('direction', LedgerDirection::Debit->value)
            ->ofOrders($held()->whereNotNull('order_id')->select('order_id'));

        return Money::fromDecimal($held()->sum('amount') ?? 0)
            ->subtract(Money::fromDecimal($refunded->sum('amount') ?? 0));
    }

    public function releasableQuery(DateTimeInterface $now): Builder
    {
        return SellerLedgerEntry::query()
            ->where('hold_status', LedgerHoldStatus::OnHold->value)
            ->where('release_at', '<=', $now)
            ->whereDoesntHave('order.refundRequests', fn (Builder $q) => $q
                ->where('status', RefundRequestStatus::Pending->value));
    }
}
