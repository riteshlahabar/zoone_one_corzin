<?php

declare(strict_types=1);

namespace Modules\Customer\Store\Livewire;

use App\Models\Coupon;
use App\Models\Seller;
use App\Repositories\Contracts\CartRepositoryContract;
use App\Repositories\Contracts\OfferRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;
use App\Support\IstDate;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Modules\Customer\Offer\Support\OfferPresenter;
use Modules\Customer\Shell\PendingCoupon;

/**
 * "Offers at this shop" on `/stores/{id}`: the store's live coupons, best
 * first, each with an Apply button.
 *
 * Apply only remembers the code (PendingCoupon, the same as the store link's
 * `?coupon=CODE`); the cart or the booking review applies it through the
 * normal checks. The id from the browser is looked up among this store's live
 * offers, so another store's or an ended offer is never remembered. It works
 * for a guest: the code waits in the session through sign-in.
 */
final class StoreOffers extends Component
{
    /** Offers shown before "See all". */
    public const SHOWN = 3;

    #[Locked]
    public int $storeId;

    public bool $showAll = false;

    public function apply(int $couponId): void
    {
        $this->resetValidation('offer');
        $offer = $this->offers()->firstWhere('id', $couponId);

        if ($offer === null) {
            $this->addError('offer', 'That offer is no longer available at this shop.');

            return;
        }

        app(PendingCoupon::class)->remember($this->storeId, $offer->code);
    }

    public function toggleAll(): void
    {
        $this->showAll = ! $this->showAll;
    }

    public function render(): View
    {
        $store = $this->store();
        $offers = $this->offers();
        $cartCoupon = $offers->isEmpty() ? null : $this->cartCoupon();
        $code = app(PendingCoupon::class)->peek($this->storeId);
        $chosen = $code === null || $code === $cartCoupon?->code ? null : $offers->firstWhere('code', $code);

        return view('customer::store.offers', [
            'store' => $store,
            'total' => $offers->count(),
            'offers' => $this->showAll ? $offers : $this->firstFew($offers, $chosen),
            'chosen' => $chosen,
            'cartCoupon' => $cartCoupon,
            // The cart tries a waiting code only on a basket that has no coupon yet.
            'blockedBy' => $chosen !== null && OfferPresenter::usedInCart($chosen, $store) ? $cartCoupon : null,
        ]);
    }

    /** The best few, and always the chosen one: a store link may choose a lower one. */
    private function firstFew(Collection $offers, ?Coupon $chosen): Collection
    {
        $few = $offers->take(self::SHOWN);

        return $chosen === null || $few->contains($chosen)
            ? $few
            : $few->take(self::SHOWN - 1)->push($chosen);
    }

    private function offers(): Collection
    {
        return app(OfferRepositoryContract::class)->liveForStore((int) $this->store()->id, IstDate::now());
    }

    /** The coupon already on this customer's basket at this store. */
    private function cartCoupon(): ?Coupon
    {
        return Auth::id() === null
            ? null
            : app(CartRepositoryContract::class)->findForStore((int) Auth::id(), $this->storeId)?->coupon;
    }

    /** Re-checked on every load: a store that stops trading has no page and no offers. */
    private function store(): Seller
    {
        return app(SellerRepositoryContract::class)->findPubliclyListed($this->storeId)
            ?? abort(404);
    }
}
