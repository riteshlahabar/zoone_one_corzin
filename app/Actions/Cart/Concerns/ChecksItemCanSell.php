<?php

declare(strict_types=1);

namespace App\Actions\Cart\Concerns;

use App\Enums\ItemKind;
use App\Exceptions\CartLineDeniedException;
use App\Models\Item;
use App\Support\KycRequirement;
use App\Support\SubscriptionGate;

/** The refusals shared by everything that puts an item in a basket to be bought. */
trait ChecksItemCanSell
{
    /**
     * A service is booked with a date, never bought. Then two separate refusals: a store that may not trade at all, and an item
     * that cannot be sold right now. A store merely closed for the evening is
     * not one of them — a basket is allowed to outlive opening hours, and
     * PlaceOrderAction is where the shutter matters.
     *
     * @throws CartLineDeniedException
     */
    private function assertSellable(Item $item): void
    {
        if ($item->kind === ItemKind::Service) {
            throw CartLineDeniedException::bookedNotBought($item);
        }

        $seller = $item->seller;

        if ($seller === null
            || ! app(KycRequirement::class)->allowsSelling($seller)
            || ! app(SubscriptionGate::class)->allowsSelling((int) $seller->id)) {
            throw CartLineDeniedException::storeNotTrading($seller?->store_name ?? 'This store');
        }

        if (! $item->isSellable()) {
            throw CartLineDeniedException::itemUnavailable($item);
        }
    }
}
