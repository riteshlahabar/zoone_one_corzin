<?php

declare(strict_types=1);

namespace Modules\Customer\Checkout\Livewire\Concerns;

use App\Models\Cart;
use Illuminate\Database\Eloquent\Collection;
use Modules\Customer\Shell\Concerns\AppliesCoupons;

/**
 * The cart's coupon box on checkout, for a customer who came by "Buy Now" and
 * never saw the cart. The rules and lookups are AppliesCoupons'; this only
 * keeps the checkout's own state in step with a changed coupon.
 *
 * A coupon lives on the basket row, and PlaceOrderAction deletes that row as it
 * copies the discount onto the order. So once an order is placed — and before
 * any online payment can start — there is no basket left to change: a checkout
 * page still open in another tab is told so instead of touching that order.
 */
trait ChangesCouponsAtCheckout
{
    use AppliesCoupons {
        applyCoupon as private applyCouponToBasket;
        removeCoupon as private removeCouponFromBasket;
    }

    public function applyCoupon(int $cartId): void
    {
        if ($this->basketIsStillMine($cartId)) {
            $this->applyCouponToBasket($cartId);
            $this->basketsCache = null;
        }
    }

    public function removeCoupon(int $cartId): void
    {
        if ($this->basketIsStillMine($cartId)) {
            $this->removeCouponFromBasket($cartId);
            unset($this->shownCoupons[$cartId]);
            $this->basketsCache = null;
        }
    }

    /**
     * A code typed but never applied would be lost without a word, so the
     * first box holding one is shown instead of placing the order.
     *
     * @param  Collection<int, Cart>  $baskets
     */
    private function hasUnappliedCode(Collection $baskets): bool
    {
        $this->resetValidation($baskets->map(fn (Cart $cart): string => "couponCodes.{$cart->id}")->all());

        // A basket with a coupon shows no box, so what is left in it does not count.
        $cart = $baskets->first(fn (Cart $cart): bool => $cart->coupon_id === null
            && is_string($this->couponCodes[$cart->id] ?? null)
            && trim($this->couponCodes[$cart->id]) !== '');

        if ($cart === null) {
            return false;
        }

        $field = "couponCodes.{$cart->id}";
        $this->addError($field, 'Press Apply to use this code, or clear it to continue.');
        $this->dispatch('crud-focus-invalid', field: $field);

        return true;
    }

    /**
     * Someone else's basket id and one already ordered get the same answer,
     * so the message tells a guesser nothing.
     */
    private function basketIsStillMine(int $cartId): bool
    {
        $mine = $this->baskets()->contains('id', $cartId);

        $this->blocked = $mine ? null : 'That basket has already been ordered or emptied. Look in My Orders for an order you placed.';

        return $mine;
    }

    /** The shell's shared toast; shell/notify-script hands it to notify(). */
    private function toast(string $message): void
    {
        $this->dispatch('cart-notify', message: $message);
    }
}
