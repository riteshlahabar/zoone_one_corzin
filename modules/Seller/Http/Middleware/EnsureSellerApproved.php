<?php

declare(strict_types=1);

namespace Modules\Seller\Http\Middleware;

use App\Support\SellerPanelAccess;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Modules\Seller\Shell\CurrentStore;
use Symfony\Component\HttpFoundation\Response;

/**
 * The door to the store screens (orders, listings, settings). The seller
 * account must be KYC-approved and the seller must have a store that may run;
 * otherwise the account status screen, or Store Management to add the first
 * store, explains what is missing. Checked on every request, so a direct URL
 * cannot skip it.
 *
 * An approved seller whose changed KYC paper is being checked again comes in
 * too, with a notice on every screen (SellerPanelAccess).
 */
final class EnsureSellerApproved
{
    public function handle(Request $request, Closure $next): Response
    {
        $current = app(CurrentStore::class);
        $account = $current->account();

        $access = app(SellerPanelAccess::class);

        // Account-level: KYC approval and the common papers verified, or being checked again.
        if ($account === null || ! $access->allowsAccount($account)) {
            return redirect()->route('seller.status');
        }

        $seller = $current->get();

        if ($seller === null) {
            return redirect()->route('seller.stores.index')
                ->with('warning', 'Create your first store to start selling.');
        }

        if (! $access->allowsStore($seller)) {
            return redirect()->route('seller.stores.index')
                ->with('warning', '"'.$seller->store_name.'" cannot be managed right now: '.$seller->status->label().'.');
        }

        if ($access->isRechecking($account)) {
            View::share('panelNotice', [
                'message' => SellerPanelAccess::RECHECK_NOTICE,
                'label' => 'View KYC documents',
                'url' => route('seller.kyc'),
            ]);
        }

        return $next($request);
    }
}
