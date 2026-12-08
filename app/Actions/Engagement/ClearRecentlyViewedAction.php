<?php

declare(strict_types=1);

namespace App\Actions\Engagement;

use App\Models\RecentlyViewedItem;
use App\Models\User;

/** The Recently Viewed screen's "Clear history": this customer's rows only. */
final class ClearRecentlyViewedAction
{
    public function handle(User $customer): void
    {
        RecentlyViewedItem::query()->forCustomer((int) $customer->id)->delete();
    }
}
