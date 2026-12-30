<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Enquiry;
use App\Repositories\Contracts\EnquiryRepositoryContract;
use Illuminate\Database\Eloquent\Builder;

final class EnquiryRepository implements EnquiryRepositoryContract
{
    public function inboxQuery(int $sellerId, string $tab = 'open'): Builder
    {
        $query = Enquiry::query()->where('seller_id', $sellerId)->with(['customer', 'item', 'traderProduct']);

        match ($tab) {
            'open' => $query->whereNull('replied_at'),
            'answered' => $query->whereNotNull('replied_at'),
            default => null,
        };

        return $query->orderByDesc('created_at')->orderByDesc('id');
    }

    public function findForSeller(int $enquiryId, int $sellerId): ?Enquiry
    {
        return Enquiry::query()->where('seller_id', $sellerId)->with(['customer', 'item', 'traderProduct'])->find($enquiryId);
    }

    public function openCount(int $sellerId): int
    {
        return Enquiry::query()->where('seller_id', $sellerId)->whereNull('replied_at')->count();
    }

    public function latestForCustomer(int $customerId, int $itemId): ?Enquiry
    {
        return Enquiry::query()
            ->where('customer_id', $customerId)
            ->where('item_id', $itemId)
            ->latest('id')
            ->first();
    }

    public function latestForStore(int $customerId, int $sellerId): ?Enquiry
    {
        return Enquiry::query()
            ->where('customer_id', $customerId)
            ->where('seller_id', $sellerId)
            ->whereNull('item_id')
            ->with('traderProduct')
            ->latest('id')
            ->first();
    }
}
