<?php

declare(strict_types=1);

namespace Modules\Seller\Http\Middleware;

use App\Support\SellerPanelAccess;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Modules\Seller\Shell\CurrentStore;
use Modules\Seller\Shell\SellerMenu;
use Symfony\Component\HttpFoundation\Response;

/**
 * Feeds the shared Cuba shell. The sidebar and header name no route of their
 * own; each panel hands them this set, which is why both panels reuse one
 * layout unchanged.
 */
final class ShareSellerMenu
{
    public function __construct(private readonly SellerMenu $menu) {}

    public function handle(Request $request, Closure $next): Response
    {
        $seller = app(CurrentStore::class)->get();

        $mayTrade = $seller !== null && app(SellerPanelAccess::class)->allowsStore($seller);

        View::share([
            'panelMenu' => $this->menu->for($seller, $mayTrade),
            'panelHome' => 'seller.dashboard',
            // The Back button's last resort: the dashboard is closed until the store may trade.
            'panelBackHome' => $mayTrade ? 'seller.dashboard' : 'seller.status',
            'panelTitle' => 'Seller',
            'panelLabel' => $seller?->store_name ?? 'Seller panel',
            'logoutRoute' => 'seller.logout',
            'panelSeller' => $seller,
            // EnsureSellerApproved fills this on the store screens.
            'panelNotice' => null,
        ]);

        return $next($request);
    }
}
