<?php

declare(strict_types=1);

namespace Modules\Seller\Shell;

use App\Models\Seller;
use App\Models\SellerAccount;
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
 */
final class CurrentStore
{
    private const SESSION_KEY = 'seller.store_id';

    public function account(): ?SellerAccount
    {
        $user = Auth::user();

        return $user === null ? null : SellerAccount::query()->where('user_id', $user->getAuthIdentifier())->first();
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

    /** Switch to one of the account's own stores; false when it is not theirs. */
    public function select(int $storeId): bool
    {
        $account = $this->account();

        if ($account === null || ! $account->stores()->whereKey($storeId)->exists()) {
            return false;
        }

        session()->put(self::SESSION_KEY, $storeId);

        return true;
    }

    /** @return Builder<Seller>|null */
    private function query(): ?Builder
    {
        $account = $this->account();

        if ($account === null) {
            return null;
        }

        $picked = (int) session(self::SESSION_KEY, 0);
        $stores = Seller::query()->where('seller_account_id', $account->id);

        if ($picked > 0 && (clone $stores)->whereKey($picked)->exists()) {
            return $stores->whereKey($picked);
        }

        return $stores->orderBy('id');
    }
}
