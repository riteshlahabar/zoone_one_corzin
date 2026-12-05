<?php

declare(strict_types=1);

namespace Modules\Seller\Shell;

use App\Models\Seller;
use Illuminate\Support\Facades\Auth;

/**
 * The one place any seller screen is allowed to get hold of a seller record.
 *
 * It is always the signed-in account's own store, read back off the session,
 * never a store named in a URL. That is deliberate — it leaves no identifier
 * for a seller to tamper with, so the IDOR rule in docs/rules/security.md is
 * satisfied here once rather than per screen.
 *
 * It lives in Shell/ rather than Store/ because every sub-module needs it:
 * Order and Catalog scope each of their queries by the id it hands back.
 *
 * Nothing in this class accepts an id. If a future screen needs one, it does
 * not belong here.
 */
final class CurrentStore
{
    public function get(): ?Seller
    {
        return Auth::user()?->seller()->first();
    }

    /** The same store with its vertical loaded, for screens that show the floor. */
    public function withVertical(): ?Seller
    {
        return Auth::user()?->seller()->with('superCategory')->first();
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
}
