<?php

declare(strict_types=1);

namespace Modules\Seller\Http\Middleware;

use App\Support\KycRequirement;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guards every trading screen. Only SellerStatus::Approved may trade, so a
 * pending, rejected or suspended store is sent to its status page instead of
 * being shown a catalog it cannot sell from.
 *
 * Runs after EnsureSellerRole, which has already proved the account is a seller.
 */
final class EnsureSellerApproved
{
    public function handle(Request $request, Closure $next): Response
    {
        $seller = Auth::user()?->seller;

        // KYC is compulsory: approved but not yet verified still means "not yet".
        if ($seller === null || ! app(KycRequirement::class)->allowsTrading($seller)) {
            return redirect()->route('seller.status');
        }

        return $next($request);
    }
}
