<?php

declare(strict_types=1);

namespace Modules\Seller\Marketing\Livewire;

use App\Enums\StaffPermission;
use App\Models\Seller;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Modules\Seller\Access\PanelGate;
use Modules\Seller\Shell\CurrentStore;
use Modules\Seller\Shell\OfferInvitation;
use Modules\Seller\Shell\OfferTurn;

/**
 * "Add your first offer for <store>" (owner, 30-12-2026). The dashboard and My
 * Stores draw it when PanelPopups says it is due for the open store; the browser
 * opens it after the page is shown, and only then is the store's turn used up.
 *
 * The page names the store and the id is locked, so the popup stays with that
 * store also when another tab opened a different one. It is looked up among the
 * stores the signed-in user may open every time.
 */
final class AddOfferPopup extends Component
{
    #[Locked]
    public int $storeId;

    #[Locked]
    public bool $due = true;

    #[Locked]
    public bool $open = false;

    /** Both pages are open to all staff, so the popup checks the right to add offers on every call. */
    public function boot(PanelGate $gate): void
    {
        abort_unless($gate->may(StaffPermission::Coupons), 403);
    }

    /** Asked again: the page may have been open for a while, or in two tabs. */
    public function showDue(OfferInvitation $invitation, OfferTurn $turn): void
    {
        $this->due = false;
        $store = $this->store();

        if (! $this->open && $invitation->isDue($store)) {
            $this->open = $turn->take((int) $store->id);
        }
    }

    public function later(): void
    {
        $this->open = false;
    }

    /** The add coupon form, with the panel switched to this store. */
    public function addOffer(): void
    {
        app(CurrentStore::class)->select((int) $this->store()->id);
        $this->redirectRoute('seller.coupon.create', navigate: false);
    }

    public function render(): View
    {
        return view('seller-marketing::add-offer-popup', [
            'storeName' => $this->open ? $this->store()->store_name : null,
        ]);
    }

    private function store(): Seller
    {
        $store = app(CurrentStore::class)->stores()?->with('category.parent')->whereKey($this->storeId)->first();
        abort_if($store === null, 404);

        return $store;
    }
}
