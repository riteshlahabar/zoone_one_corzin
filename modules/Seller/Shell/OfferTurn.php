<?php

declare(strict_types=1);

namespace Modules\Seller\Shell;

use Illuminate\Support\Facades\Cache;

/**
 * Whether the "Add your first offer" popup was shown for a store since the
 * seller last switched to it or signed in (owner, 30-12-2026). Kept in the
 * session per store: signing out ends the session, so each sign-in starts clean.
 */
final class OfferTurn
{
    private const SHOWN = 'seller.offer_shown.';

    /** Longer than any request takes; after that the session itself says it. */
    private const CLAIM_SECONDS = 60;

    public function isOpen(int $storeId): bool
    {
        return ! session()->has(self::SHOWN.$storeId);
    }

    /**
     * Uses the turn up as the popup opens. False when another tab was first:
     * two requests at the same moment read the same session, so the cache
     * decides. Both write the session, as the one that ends last is kept.
     */
    public function take(int $storeId): bool
    {
        $first = Cache::add($this->claim($storeId), true, self::CLAIM_SECONDS);
        session()->put(self::SHOWN.$storeId, true);

        return $first;
    }

    /** The seller switched to this store. */
    public function renew(int $storeId): void
    {
        session()->forget(self::SHOWN.$storeId);
        Cache::forget($this->claim($storeId));
    }

    private function claim(int $storeId): string
    {
        return 'offer-popup.'.session()->getId().'.'.$storeId;
    }
}
