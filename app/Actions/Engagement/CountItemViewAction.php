<?php

declare(strict_types=1);

namespace App\Actions\Engagement;

use App\Models\Item;
use App\Models\ItemDailyView;
use App\Models\User;
use App\Support\IstDate;
use App\Support\ItemViews\ItemsSeenToday;
use App\Support\ItemViews\VisitorRequest;
use App\Support\SellerMembership;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

use function Illuminate\Support\defer;

/**
 * Adds one to an item's views for today: once per visitor per item per day,
 * guests included. Admins, the item's own seller and bots are not counted.
 *
 * The visitor's session decides "once"; the counter is written after the page
 * has been sent, so it can neither slow the item page nor break it.
 */
final class CountItemViewAction
{
    public function __construct(
        private readonly ItemsSeenToday $seen,
        private readonly SellerMembership $membership,
    ) {}

    public function handle(Item $item, ?User $viewer, Request $request): void
    {
        $itemId = (int) $item->id;

        if (! VisitorRequest::isPersonOpeningPage($request)
            || ($viewer !== null && $this->isInsider($viewer, $item))
            || ! $this->seen->markFirstToday($itemId)) {
            return;
        }

        $day = IstDate::today()->toDateString();

        defer(fn () => $this->addOne($itemId, $day));
    }

    private function isInsider(User $viewer, Item $item): bool
    {
        return $viewer->isAdmin()
            || ($viewer->isSeller() && (int) $item->seller?->account()->value('user_id') === (int) $viewer->id)
            || ($viewer->isSellerStaff() && (int) $item->seller?->seller_account_id === (int) $this->membership->account($viewer)?->id);
    }

    /**
     * Each statement is atomic, so two visitors at once are both counted: the
     * unique key lets one of them create the day's row, at zero, and each
     * then adds its own one.
     */
    private function addOne(int $itemId, string $day): void
    {
        $row = ['item_id' => $itemId, 'viewed_on' => $day];

        try {
            if (ItemDailyView::query()->where($row)->increment('views') === 0) {
                ItemDailyView::query()->insertOrIgnore([...$row, 'views' => 0]);
                ItemDailyView::query()->where($row)->increment('views');
            }
        } catch (QueryException $e) {
            // Before the table is migrated there is nothing to report on every view.
            if (Schema::hasTable('item_daily_views')) {
                report($e);
            }
        }
    }
}
