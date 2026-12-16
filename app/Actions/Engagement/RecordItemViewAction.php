<?php

declare(strict_types=1);

namespace App\Actions\Engagement;

use App\Models\Item;
use App\Models\RecentlyViewedItem;
use App\Models\User;

/**
 * Notes that a signed-in customer opened an item's page. The time is now(), on
 * the clock every timestamp column is written in (see App\Support\IstDate).
 *
 * One row per (customer, item): a repeat visit moves viewed_at forward rather
 * than adding a row. Then anything past the newest RecentlyViewedItem::KEEP is
 * trimmed, so the table is bounded per customer however much they browse.
 */
final class RecordItemViewAction
{
    public function handle(User $customer, Item $item): void
    {
        $customerId = (int) $customer->id;

        RecentlyViewedItem::query()->upsert(
            [[
                'customer_id' => $customerId,
                'item_id' => (int) $item->id,
                'viewed_at' => now(),
            ]],
            ['customer_id', 'item_id'],
            ['viewed_at'],
        );

        $this->trim($customerId);
    }

    private function trim(int $customerId): void
    {
        $keep = RecentlyViewedItem::query()
            ->forCustomer($customerId)
            ->orderByDesc('viewed_at')
            ->orderByDesc('id')
            ->limit(RecentlyViewedItem::KEEP)
            ->pluck('id');

        if ($keep->count() < RecentlyViewedItem::KEEP) {
            return;
        }

        RecentlyViewedItem::query()
            ->forCustomer($customerId)
            ->whereNotIn('id', $keep->all())
            ->delete();
    }
}
