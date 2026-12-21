<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Item;
use App\Models\ItemChangeRequest;
use App\Repositories\Contracts\ProductApprovalRepositoryContract;
use App\Support\LikePattern;
use Illuminate\Database\Eloquent\Builder;

final class ProductApprovalRepository implements ProductApprovalRepositoryContract
{
    public function queue(): Builder
    {
        return Item::query()
            ->with([
                'seller:id,seller_account_id,is_published,store_name',
                'category:id,name,parent_id',
                'category.parent:id,name',
                'changeRequest:id,item_id,status,reason',
            ])
            ->where(fn (Builder $any) => $any
                ->where(fn (Builder $waiting) => $waiting->awaitingApproval())
                ->orWhere(fn (Builder $refused) => $refused->approvalRejected()));
    }

    public function waitingCount(): int
    {
        return Item::query()->awaitingApproval()->count();
    }

    public function newCountForSeller(int $sellerId): int
    {
        return Item::query()->forSeller($sellerId)->newForApproval()->count();
    }

    public function nextWaiting(?int $exceptId = null): ?int
    {
        $id = Item::query()->awaitingApproval()
            ->when($exceptId !== null, fn (Builder $q) => $q->whereKeyNot($exceptId))
            ->orderBy('approval_requested_at')->orderBy('id')
            ->value('id');

        return $id === null ? null : (int) $id;
    }

    public function findForReview(int $id): ?Item
    {
        return Item::query()
            ->reviewable()
            ->with([
                'seller.category', 'category.parent', 'gstRate', 'changeRequest.reviewedBy:id,name', 'statusChangedBy:id,name',
                'images', 'variants.images', 'variants.attributeValues.option', 'variants.attributeValues.attribute',
            ])
            ->find($id);
    }

    public function lock(int $id, ?int $sellerId = null): ?Item
    {
        return Item::query()
            ->when($sellerId !== null, fn (Builder $q) => $q->forSeller((int) $sellerId))
            ->lockForUpdate()
            ->find($id);
    }

    public function changeOf(int $itemId): ?ItemChangeRequest
    {
        // Not locked itself: whoever writes it holds the product's row (lock()).
        return ItemChangeRequest::query()->where('item_id', $itemId)->first();
    }

    public function proposesPhoto(string $path): bool
    {
        // The random file name alone: JSON writes the slashes of a path differently per database.
        return ItemChangeRequest::query()->where('proposed', 'like', LikePattern::contains(basename($path)))->exists();
    }
}
