<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Exceptions\DeleteBlockedException;
use App\Models\Booking;
use App\Models\CartLine;
use App\Models\CartService;
use App\Models\Item;
use App\Models\ItemImage;
use App\Models\OrderLine;
use App\Models\Review;
use App\Repositories\Contracts\ProductApprovalRepositoryContract;
use Illuminate\Support\Facades\DB;

/**
 * Permanently deletes a seller's product, food item or service (decision
 * #43): only one that was never ordered, booked or reviewed, together with
 * its variations or packages. It leaves every cart, and its photos are
 * deleted once no other listing uses them. A change waiting for approval goes
 * with it. Anything with history can only
 * be unpublished, so orders, bookings and financial records stay intact.
 */
final class DeleteOwnListingAction
{
    public function __construct(
        private readonly DeleteUnusedItemPhotosAction $photos,
        private readonly ProductApprovalRepositoryContract $approvals,
    ) {}

    public function handle(Item $listing): void
    {
        if ($listing->parent_item_id !== null) {
            throw new \InvalidArgumentException('Delete a variation from its product instead.');
        }

        $ids = Item::query()->where('parent_item_id', $listing->id)->pluck('id')->push($listing->id)->all();

        $history = [
            'orders' => OrderLine::query()->whereIn('item_id', $ids)->distinct()->count('order_id'),
            'bookings' => Booking::query()->where(fn ($q) => $q->whereIn('service_item_id', $ids)->orWhereIn('package_item_id', $ids)
                ->orWhereHas('services', fn ($s) => $s->whereIn('service_item_id', $ids)->orWhereIn('package_item_id', $ids)))->count(),
            'reviews' => Review::query()->whereIn('item_id', $ids)->count(),
        ];

        if (array_sum($history) > 0) {
            throw DeleteBlockedException::because('listing', array_filter($history));
        }

        $change = $this->approvals->changeOf((int) $listing->id);

        $paths = Item::query()->whereIn('id', $ids)->whereNotNull('image_path')->pluck('image_path')
            ->merge(ItemImage::query()->whereIn('item_id', $ids)->pluck('path'))
            ->merge($change?->change()->photoPaths() ?? [])
            ->unique()->values();

        DB::transaction(function () use ($ids, $listing, $change): void {
            $change?->delete();
            CartLine::query()->whereIn('item_id', $ids)->delete();
            CartService::query()->whereIn('item_id', $ids)->delete();
            Item::query()->where('parent_item_id', $listing->id)->get()->each->delete();
            $listing->delete();
        });

        $this->photos->handle($paths, (int) $listing->seller_id);
    }
}
