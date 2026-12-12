<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Exceptions\DeleteBlockedException;
use App\Models\Booking;
use App\Models\CartLine;
use App\Models\Item;
use App\Models\ItemImage;
use App\Models\OrderLine;
use App\Models\Review;
use App\Support\ItemPhotoUrl;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Permanently deletes a seller's product, food item or service (decision
 * #43): only one that was never ordered, booked or reviewed, together with
 * its variations or packages. It leaves every cart, and its photos are
 * deleted once no other listing uses them. Anything with history can only
 * be unpublished, so orders, bookings and financial records stay intact.
 */
final class DeleteOwnListingAction
{
    public function handle(Item $listing): void
    {
        if ($listing->parent_item_id !== null) {
            throw new \InvalidArgumentException('Delete a variation from its product instead.');
        }

        $ids = Item::query()->where('parent_item_id', $listing->id)->pluck('id')->push($listing->id)->all();

        $history = [
            'orders' => OrderLine::query()->whereIn('item_id', $ids)->distinct()->count('order_id'),
            'bookings' => Booking::query()->where(fn ($q) => $q->whereIn('service_item_id', $ids)->orWhereIn('package_item_id', $ids))->count(),
            'reviews' => Review::query()->whereIn('item_id', $ids)->count(),
        ];

        if (array_sum($history) > 0) {
            throw DeleteBlockedException::because('listing', array_filter($history));
        }

        $paths = Item::query()->whereIn('id', $ids)->whereNotNull('image_path')->pluck('image_path')
            ->merge(ItemImage::query()->whereIn('item_id', $ids)->pluck('path'))
            ->unique()->values();

        DB::transaction(function () use ($ids, $listing): void {
            CartLine::query()->whereIn('item_id', $ids)->delete();
            Item::query()->where('parent_item_id', $listing->id)->get()->each->delete();
            $listing->delete();
        });

        foreach ($paths as $path) {
            $stillUsed = Item::query()->where('image_path', $path)->exists()
                || ItemImage::query()->where('path', $path)->exists();

            if (! $stillUsed && ItemPhotoUrl::isStored((string) $path)) {
                Storage::disk('public')->delete((string) $path);
            }
        }
    }
}
