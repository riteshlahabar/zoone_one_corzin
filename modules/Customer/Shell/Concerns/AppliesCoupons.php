<?php

declare(strict_types=1);

namespace Modules\Customer\Shell\Concerns;

use App\Actions\Coupon\ApplyCouponAction;
use App\Actions\Coupon\RemoveCouponAction;
use App\Exceptions\CouponRejectedException;
use App\Models\Cart;
use App\Repositories\Contracts\CartRepositoryContract;
use Modules\Customer\Shell\PendingCoupon;

/**
 * The coupon box on each store's basket, on the cart and on checkout. A code
 * is text, never money: the discount is worked out on the server from the
 * coupon row every render.
 *
 * The cart id comes from the browser, so it goes through the customer-scoped
 * findForCustomer() first; the code is then looked up only in that basket's
 * store, so store A's code typed into store B's box is "not valid here".
 *
 * Requires the host component to provide customerId() and toast().
 */
trait AppliesCoupons
{
    /** @var array<int, mixed> Code typed per cart id. */
    public array $couponCodes = [];

    public function applyCoupon(int $cartId): void
    {
        $field = "couponCodes.{$cartId}";
        $typed = $this->couponCodes[$cartId] ?? '';
        $code = is_string($typed) ? strtoupper(trim($typed)) : '';
        $this->resetValidation($field);

        $problem = match (true) {
            $code === '' => 'Enter a coupon code, or apply one of the available offers.',
            preg_match('/^[A-Z0-9]{4,20}$/', $code) !== 1 => 'Coupon codes are 4 to 20 letters and digits, no spaces.',
            default => null,
        };

        if ($problem === null) {
            try {
                $coupon = app(ApplyCouponAction::class)->handle($this->ownCart($cartId), $code);
                $this->couponCodes[$cartId] = '';
                $this->toast("Coupon {$coupon->code} applied.");

                return;
            } catch (CouponRejectedException $e) {
                $problem = $e->getMessage();
            }
        }

        $this->addError($field, $problem);
        $this->dispatch('crud-focus-invalid', field: $field);
    }

    /** The "Apply" button beside an available offer. */
    public function applyOffer(int $cartId, string $code): void
    {
        $this->couponCodes[$cartId] = $code;
        $this->applyCoupon($cartId);
    }

    /**
     * A code carried from a store link (`?coupon=`) is tried once on that
     * store's basket; if it fails, it stays in the box with its reason.
     */
    private function applyPendingCoupons(): void
    {
        $pending = app(PendingCoupon::class);

        foreach (app(CartRepositoryContract::class)->allForCustomer($this->customerId()) as $cart) {
            $code = $cart->coupon_id === null ? $pending->take((int) $cart->seller_id) : null;

            if ($code !== null) {
                $this->couponCodes[$cart->id] = $code;
                $this->applyCoupon((int) $cart->id);
            }
        }
    }

    public function removeCoupon(int $cartId): void
    {
        app(RemoveCouponAction::class)->handle($this->ownCart($cartId));
        $this->resetValidation("couponCodes.{$cartId}");
        $this->toast('Coupon removed.');
    }

    private function ownCart(int $cartId): Cart
    {
        $cart = app(CartRepositoryContract::class)->findForCustomer($cartId, $this->customerId());

        abort_if($cart === null, 404);

        return $cart;
    }
}
