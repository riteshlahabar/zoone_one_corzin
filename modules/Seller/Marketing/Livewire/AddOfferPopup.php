<?php

declare(strict_types=1);

namespace Modules\Seller\Marketing\Livewire;

use App\Actions\Coupon\ClaimOfferPromptAction;
use App\Enums\StaffPermission;
use App\Models\Seller;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Modules\Seller\Access\PanelGate;
use Modules\Seller\Shell\CurrentStore;
use Modules\Seller\Shell\OfferInvitation;

/**
 * "Add your first offer" (owner, 28-12-2026). The dashboard draws it when
 * OfferInvitation says it is due for the open store; the browser opens it after
 * the page is shown, and only then is the store's turn for the day used up.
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

    /** The dashboard is open to all staff, so the popup checks the right to add offers on every call. */
    public function boot(PanelGate $gate): void
    {
        abort_unless($gate->may(StaffPermission::Coupons), 403);
    }

    /** Asked again: the page may have been open for a while, or in two tabs. */
    public function showDue(OfferInvitation $invitation, ClaimOfferPromptAction $claim): void
    {
        $this->due = false;
        $store = $this->store();

        if (! $this->open && $invitation->isDue($store)) {
            $this->open = $claim->handle($store);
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
        return view('seller-marketing::add-offer-popup');
    }

    private function store(): Seller
    {
        $store = app(CurrentStore::class)->stores()?->with('category.parent')->whereKey($this->storeId)->first();
        abort_if($store === null, 404);

        return $store;
    }
}
