<?php

declare(strict_types=1);

namespace Modules\Seller\Store\Livewire;

use App\Actions\Seller\ToggleStoreOpenAction;
use App\Enums\StaffPermission;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Modules\Seller\Access\PanelGate;
use Modules\Seller\Shell\Concerns\StaysOnItsStore;
use Modules\Seller\Shell\CurrentStore;
use Modules\Seller\Shell\StoreWords;

/**
 * The shutter — the one control a seller touches many times a day, so it is
 * an inline switch on the screen they land on rather than a settings page
 * they have to navigate to.
 *
 * Nested, not full-page: it re-renders itself on a click, which is why it
 * reports the result in its own badge instead of a flash banner the shared
 * layout would never redraw.
 */
final class StoreShutter extends Component
{
    use StaysOnItsStore;

    /** It sits on the dashboard, which every staff user opens, so it checks its own permission on every call. */
    public function boot(PanelGate $gate): void
    {
        abort_unless($gate->may(StaffPermission::Settings), 403);
    }

    public function render(): View
    {
        // Only ever rendered behind seller.approved, which has already proved
        // a store exists, so the view needs no null branch of its own.
        $store = app(CurrentStore::class)->orFail();

        return view('seller-store::shutter', [
            'store' => $store,
            // The switch shows the shutter; the badge shows the whole truth,
            // which also takes the trading window and the status into account.
            'isOpenNow' => $store->isOpenNow(),
            'orders' => StoreWords::for($store)->orders,
        ]);
    }

    /**
     * ToggleStoreOpenAction refuses to open a store that may not trade, so a
     * status change between page load and click cannot be used to slip open.
     */
    public function toggle(): void
    {
        app(ToggleStoreOpenAction::class)->handle(app(CurrentStore::class)->orFail());
    }
}
