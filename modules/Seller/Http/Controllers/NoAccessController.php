<?php

declare(strict_types=1);

namespace Modules\Seller\Http\Controllers;

use App\Support\SellerPanelAccess;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Modules\Seller\Access\PanelGate;
use Modules\Seller\Shell\CurrentStore;

/**
 * Where a staff user lands when no shop is open to it: the seller account may
 * not trade, or the owner gave it no shop. It says so in one line; the reasons
 * and the papers are on the owner's own screens.
 */
final class NoAccessController
{
    public function __invoke(CurrentStore $current, SellerPanelAccess $access, PanelGate $gate): View|RedirectResponse
    {
        $account = $current->account();
        $trades = $account !== null && $access->allowsAccount($account);

        if ($gate->isOwner() || ($trades && $current->get() !== null)) {
            return redirect()->route('seller.dashboard');
        }

        return view('seller-access::refused', [
            'pageTitle' => 'Shop not open',
            'heading' => $trades ? 'No shop is given to you' : 'This seller account is not open right now',
            'message' => $trades
                ? 'Ask the account owner to choose the shops you may open.'
                : 'You can work here again when ZooneOne opens the account. Ask the account owner for details.',
        ]);
    }
}
