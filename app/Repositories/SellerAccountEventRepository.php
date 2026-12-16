<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\SellerEvent;
use App\Models\Seller;
use App\Models\SellerAccountEvent;
use App\Repositories\Contracts\SellerAccountEventRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class SellerAccountEventRepository implements SellerAccountEventRepositoryContract
{
    public function historyQuery(int $sellerId): Builder
    {
        // The store's own events, and its account's events that name no store (KYC, approval).
        $accountId = Seller::query()->whereKey($sellerId)->select('seller_account_id');

        return SellerAccountEvent::query()
            ->where(fn (Builder $q) => $q->where('seller_id', $sellerId)
                ->orWhere(fn (Builder $account) => $account->whereNull('seller_id')->where('seller_account_id', $accountId)))
            ->with('actor:id,name');
    }

    public function accountHistoryQuery(int $accountId): Builder
    {
        return SellerAccountEvent::query()
            ->where('seller_account_id', $accountId)
            ->with(['actor:id,name', 'seller:id,store_name']);
    }

    public function kycPaperEvents(int $accountId): Collection
    {
        return SellerAccountEvent::query()
            ->where('seller_account_id', $accountId)
            ->whereIn('event', [
                SellerEvent::KycDocumentVerified->value, SellerEvent::KycDocumentUnverified->value,
                SellerEvent::KycDocumentRejected->value, SellerEvent::KycDocumentReplaced->value,
                SellerEvent::KycDocumentDeleted->value,
            ])
            ->orderBy('id')
            ->get(['id', 'event', 'meta']);
    }
}
