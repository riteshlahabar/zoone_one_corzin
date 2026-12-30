<?php

declare(strict_types=1);

namespace Modules\Seller\Shell;

use App\Models\Seller;
use App\Models\SellerAccount;
use App\Support\SellerMembership;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * The one place any seller screen is allowed to get hold of a store record.
 *
 * One seller account may run several stores (Option A). The store a screen
 * works on is the one the seller picked in Store Management, remembered in
 * the session; it is re-checked against the signed-in account on every read,
 * so a tampered session or a store moved to another account resolves to
 * nothing of someone else's. Without a pick, the account's first store.
 *
 * Nothing in this class trusts an id from a request. The only way to change
 * the pick is select(), which checks ownership itself.
 *
 * Whose account and which of its stores is SellerMembership's answer: the
 * owner has all of them, a staff user only the ones the owner ticked.
 */
final class CurrentStore
{
    private const SESSION_KEY = 'seller.store_id';

    public function __construct(
        private readonly SellerMembership $membership,
        private readonly OfferTurn $offerTurn,
    ) {}

    /** The account this login works in: a staff user's is its employer's. */
    public function account(): ?SellerAccount
    {
        return $this->membership->account(Auth::user());
    }

    /**
     * Every store of the account this login may open; null without an account.
     *
     * @return Builder<Seller>|null
     */
    public function stores(): ?Builder
    {
        return $this->membership->stores(Auth::user());
    }

    public function get(): ?Seller
    {
        return $this->query()?->first();
    }

    /** The same store with its marketplace category loaded. */
    public function withVertical(): ?Seller
    {
        return $this->query()?->with('category.parent')->first();
    }

    /**
     * For a screen that cannot render without a store. A seller account with
     * no store row is a data fault, not a 403 — the panel door already proved
     * the account may be here.
     */
    public function orFail(): Seller
    {
        $store = $this->get();
        abort_if($store === null, 404);

        return $store;
    }

    /**
     * Switch to one of the stores this login may open; false for any other.
     * Every switch comes through here, so this is where a store gets a new turn
     * for its "Add your first offer" popup. Picking the open store again is no switch.
     */
    public function select(int $storeId): bool
    {
        if (! $this->stores()?->whereKey($storeId)->exists()) {
            return false;
        }

        if ((int) $this->get()?->id !== $storeId) {
            $this->offerTurn->renew($storeId);
        }

        session()->put(self::SESSION_KEY, $storeId);

        return true;
    }

    /** @return Builder<Seller>|null */
    private function query(): ?Builder
    {
        $stores = $this->stores();

        if ($stores === null) {
            return null;
        }

        $picked = (int) session(self::SESSION_KEY, 0);

        if ($picked > 0 && (clone $stores)->whereKey($picked)->exists()) {
            return $stores->whereKey($picked);
        }

        return $stores->orderBy('id');
    }
}
