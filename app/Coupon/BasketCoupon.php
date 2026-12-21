<?php

declare(strict_types=1);

namespace App\Coupon;

use App\Actions\Coupon\RedeemCouponAction;
use App\Actions\Order\Data\OrderLineData;
use App\Exceptions\CheckoutBlockedException;
use App\Exceptions\CouponRejectedException;
use App\Models\Cart;
use App\Models\CommissionSlab;
use App\Models\Order;
use App\Pricing\Data\PricedCart;
use App\Support\Money;

/**
 * The coupon applied to a basket, as the cart, checkout and PlaceOrderAction
 * each need it. A coupon is only ever read through the cart's own coupon_id,
 * and only counts if it belongs to the cart's store — so store A's coupon
 * cannot ride on store B's basket even if a row were tampered with.
 */
final class BasketCoupon
{
    public function __construct(
        private readonly CouponEligibility $eligibility,
        private readonly RedeemCouponAction $redeem,
    ) {}

    /** For display: the quote, or null when no coupon is applied. */
    public function quote(Cart $cart, PricedCart $priced): ?CouponQuote
    {
        $coupon = $cart->coupon_id === null ? null : $cart->loadMissing('coupon')->coupon;

        if ($coupon === null || (int) $coupon->seller_id !== (int) $cart->seller_id) {
            return null;
        }

        try {
            $discount = $this->eligibility->discountFor($coupon, $priced->itemsTotal, (int) $cart->customer_id);
        } catch (CouponRejectedException $e) {
            return new CouponQuote($coupon, Money::zero(), $e->getMessage());
        }

        return new CouponQuote($coupon, $discount);
    }

    /**
     * For PlaceOrderAction: the quote that will be charged, or a refusal the
     * checkout shows as written. A coupon that stopped applying blocks the
     * order rather than silently vanishing from the total.
     *
     * @throws CheckoutBlockedException
     */
    public function forCheckout(Cart $cart, PricedCart $priced): ?CouponQuote
    {
        $quote = $this->quote($cart, $priced);

        if ($quote !== null && ! $quote->applies()) {
            throw new CheckoutBlockedException(
                "Coupon {$quote->coupon->code}: {$quote->problem} Remove the coupon to order without it."
            );
        }

        return $quote;
    }

    /**
     * Takes the coupon use for the just-written order, inside
     * PlaceOrderAction's transaction.
     *
     * @throws CheckoutBlockedException
     */
    public function redeem(Order $order, ?CouponQuote $quote): void
    {
        if ($quote === null) {
            return;
        }

        try {
            $this->redeem->handle($order, $quote);
        } catch (CouponRejectedException $e) {
            throw new CheckoutBlockedException("Coupon {$quote->coupon->code}: {$e->getMessage()} Remove the coupon to order without it.");
        }
    }

    /**
     * The lines carrying their proportional share of the discount, with
     * commission and GST worked out on the discounted amounts.
     *
     * @param  list<OrderLineData>  $lines
     * @return list<OrderLineData>
     */
    /** @param  CommissionSlab|list<CommissionSlab>  $slab  one slab, or one per line (point 78) */
    public function allocate(array $lines, ?CouponQuote $quote, CommissionSlab|array $slab): array
    {
        if ($quote === null || $quote->discount->isZero()) {
            return $lines;
        }

        $shares = DiscountAllocator::allocate(
            $quote->discount->toPaise(),
            array_map(fn (OrderLineData $line): int => $line->lineTotal->toPaise(), $lines),
        );

        $slabs = is_array($slab) ? array_values($slab) : array_fill(0, count($lines), $slab);

        return array_map(
            fn (OrderLineData $line, int $share, CommissionSlab $lineSlab): OrderLineData => $line->withDiscount($share, $lineSlab),
            array_values($lines),
            $shares,
            $slabs,
        );
    }
}
