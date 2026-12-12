<?php

declare(strict_types=1);

namespace Modules\Seller\Http\Middleware;

use App\Support\KycRequirement;
use Closure;
use Illuminate\Http\Request;
use Modules\Seller\Shell\CurrentStore;
use Symfony\Component\HttpFoundation\Response;

/**
 * The door to the store screens (orders, listings, settings). The seller
 * account must be KYC-approved and the seller must have a store that may run;
 * otherwise the account status screen, or Store Management to add the first
 * store, explains what is missing. Checked on every request, so a direct URL
 * cannot skip it.
 */
final class EnsureSellerApproved
{
    public function handle(Request $request, Closure $next): Response
    {
        $current = app(CurrentStore::class);
        $account = $current->account();

        // Account-level: KYC approval and the common papers still verified.
        if ($account === null || ! $account->isApproved() || ! app(KycRequirement::class)->isMet($account)) {
            return redirect()->route('seller.status');
        }

        $seller = $current->get();

        if ($seller === null) {
            return redirect()->route('seller.stores.index')
                ->with('warning', 'Create your first store to start selling.');
        }

        if (! app(KycRequirement::class)->allowsTrading($seller)) {
            return redirect()->route('seller.stores.index')
                ->with('warning', '"'.$seller->store_name.'" cannot be managed right now: '.$seller->status->label().'.');
        }

        return $next($request);
    }
}
