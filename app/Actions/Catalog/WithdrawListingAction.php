<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Actions\Seller\RecordSellerEventAction;
use App\Enums\SellerEvent;
use App\Models\Item;
use App\Models\User;
use App\Support\IstDate;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Admin catalogue (point 69, answer 11): ZooneOne deactivates a listing it
 * finds inappropriate, or reactivates it, always with a reason the vendor
 * sees. Nothing else about the listing is touched — no price, stock or
 * detail — and the vendor cannot switch a deactivated listing back on.
 * Its variations and packages follow it.
 */
final class WithdrawListingAction
{
    public function __construct(private readonly RecordSellerEventAction $history) {}

    public function handle(Item $item, bool $withdraw, string $reason, User $by): Item
    {
        $reason = trim($reason);

        if (mb_strlen($reason) < 10) {
            throw new InvalidArgumentException('Give a reason of at least 10 characters; the vendor sees it.');
        }

        return DB::transaction(function () use ($item, $withdraw, $reason, $by): Item {
            $item->forceFill([
                'is_stock_blocked' => $withdraw,
                'status_reason' => $reason,
                'status_changed_at' => IstDate::now(),
                'status_changed_by' => $by->id,
            ])->save();
            Item::query()->where('parent_item_id', $item->id)->update(['is_stock_blocked' => $withdraw]);

            $this->history->handle((int) $item->seller_id, $withdraw ? SellerEvent::ListingWithdrawn : SellerEvent::ListingReinstated, $by, $reason, [
                'listing' => $item->name,
            ]);

            return $item->refresh();
        });
    }
}
