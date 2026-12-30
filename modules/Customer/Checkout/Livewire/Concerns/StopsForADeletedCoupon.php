<?php

declare(strict_types=1);

namespace Modules\Customer\Checkout\Livewire\Concerns;

use App\Exceptions\CheckoutBlockedException;
use App\Models\Cart;
use App\Repositories\Contracts\CouponRepositoryContract;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Locked;

/**
 * A store may delete a coupon while a checkout showing the lower total is
 * still open. The basket has already lost it by then, so the page keeps which
 * coupon it showed: Place order stops once and says so, and only the next
 * press orders at the new total.
 *
 * A coupon that is switched off, ended or used up is still there, and
 * BasketCoupon refuses it as before.
 */
trait StopsForADeletedCoupon
{
    /**
     * The coupon this page took off each basket's total, per cart id. Locked:
     * the browser holds it but cannot change it.
     *
     * @var array<int, array{id: int, code: string}>
     */
    #[Locked]
    public array $shownCoupons = [];

    /**
     * Called each time the page is drawn. A basket that has no coupon now keeps
     * its entry: the coupon may be a deleted one the customer was not told about.
     *
     * @param  list<array<string, mixed>>  $stores  checkoutStores()' entries
     */
    private function rememberShownCoupons(array $stores): void
    {
        foreach ($stores as ['cart' => $cart, 'coupon' => $quote]) {
            if ($quote?->applies()) {
                $this->shownCoupons[$cart->id] = ['id' => (int) $quote->coupon->id, 'code' => (string) $quote->coupon->code];
            } elseif ($quote !== null) {
                unset($this->shownCoupons[$cart->id]);
            }
        }
    }

    /** @param  Collection<int, Cart>  $baskets */
    private function aShownCouponIsDeleted(Collection $baskets): bool
    {
        $lost = $baskets->filter(fn (Cart $cart): bool => $this->lostItsCoupon($cart));

        if ($lost->isEmpty()) {
            return false;
        }

        $names = $lost->map(fn (Cart $cart): string => $this->shownCoupons[$cart->id]['code'].' from '.$cart->seller->store_name);
        $this->shownCoupons = array_diff_key($this->shownCoupons, $lost->keyBy('id')->all());
        // Read again without the deleted coupon, for the total said here and drawn next.
        $this->basketsCache = null;
        $this->blocked = CheckoutBlockedException::couponDeleted(
            $names->values()->all(),
            $this->checkoutStores()['payable'],
        )->getMessage();
        $this->dispatch('crud-focus-invalid', field: 'blocked');

        return true;
    }

    private function lostItsCoupon(Cart $cart): bool
    {
        $shown = $this->shownCoupons[$cart->id] ?? null;

        if ($shown === null) {
            return false;
        }

        // Loaded here, so PlaceOrderAction prices this basket with the same coupon.
        if ((int) $cart->coupon_id === $shown['id'] && $cart->loadMissing('coupon')->coupon !== null) {
            return false;
        }

        return app(CouponRepositoryContract::class)->findForSeller($shown['id'], (int) $cart->seller_id) === null;
    }
}
