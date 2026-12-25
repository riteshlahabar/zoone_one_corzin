<?php

declare(strict_types=1);

namespace Modules\Customer\Offer\Support;

use App\Enums\BusinessType;
use App\Enums\CouponAppliesTo;
use App\Enums\CouponType;
use App\Models\Coupon;
use App\Models\Seller;
use App\Support\IstDate;
use App\Support\Money;

/**
 * The words an offer card and the offer page print for one coupon. Every
 * line is built from the coupon's own columns — a coupon has no product
 * price, so there is no "₹299 instead of ₹429" here, only what it takes off,
 * its cap and its minimum order.
 */
final class OfferPresenter
{
    /**
     * The offer page's picture: the offer's own image, else the store's
     * cover, else the neutral placeholder.
     */
    public static function image(Coupon $coupon, ?Seller $store = null): string
    {
        $store ??= $coupon->seller;

        return $coupon->imageUrl() ?? $store?->coverUrl() ?? asset('assets/customer/placeholder.svg');
    }

    /** The same picture for a card: the small copy when there is one. */
    public static function cardImage(Coupon $coupon, ?Seller $store = null): string
    {
        $store ??= $coupon->seller;

        return $coupon->smallImageUrl() ?? $store?->smallCoverUrl() ?? asset('assets/customer/placeholder.svg');
    }

    /** "30% OFF" / "₹100 OFF". */
    public static function badge(Coupon $coupon): string
    {
        return $coupon->type === CouponType::Percent
            ? "{$coupon->percent_off}% OFF"
            : self::money($coupon->flat_off_paise).' OFF';
    }

    /** "20% off up to ₹100 on orders of ₹499 or more." */
    public static function summary(Coupon $coupon): string
    {
        return self::label($coupon).' '.self::minOrderPhrase($coupon).'.';
    }

    /** "20% off up to ₹100" / "₹50 off". */
    public static function label(Coupon $coupon): string
    {
        if ($coupon->type === CouponType::Flat) {
            return self::money($coupon->flat_off_paise).' off';
        }

        $cap = self::maxSaving($coupon);

        return "{$coupon->percent_off}% off".($cap === null ? '' : " up to {$cap}");
    }

    /** "on orders of ₹499 or more" / "on any order". */
    public static function minOrderPhrase(Coupon $coupon): string
    {
        return (int) $coupon->min_order_paise > 0
            ? 'on orders of '.self::money($coupon->min_order_paise).' or more'
            : 'on any order';
    }

    public static function minOrder(Coupon $coupon): string
    {
        return (int) $coupon->min_order_paise > 0 ? self::money($coupon->min_order_paise) : 'No minimum';
    }

    /** The cap on a percent coupon, or the flat amount itself. Null: uncapped percent. */
    public static function maxSaving(Coupon $coupon): ?string
    {
        if ($coupon->type === CouponType::Flat) {
            return self::money($coupon->flat_off_paise);
        }

        return $coupon->max_discount_paise ? self::money($coupon->max_discount_paise) : null;
    }

    /** The "You save" line on the offer page. */
    public static function youSave(Coupon $coupon): string
    {
        if ($coupon->type === CouponType::Flat) {
            return 'You save '.self::money($coupon->flat_off_paise).' '.self::minOrderPhrase($coupon).'.';
        }

        $cap = self::maxSaving($coupon);

        return "You save {$coupon->percent_off}% of your order"
            .($cap === null ? '' : ", up to {$cap}").' — '.self::minOrderPhrase($coupon).'.';
    }

    /** "Applies to products" / "Applies to services" / "Applies to products and services". */
    public static function appliesTo(Coupon $coupon): string
    {
        return 'Applies to '.mb_strtolower($coupon->applies_to->label());
    }

    public static function forProducts(Coupon $coupon): bool
    {
        return $coupon->applies_to->covers(CouponAppliesTo::Products);
    }

    public static function forServices(Coupon $coupon): bool
    {
        return $coupon->applies_to->covers(CouponAppliesTo::Services);
    }

    /** Where a chosen code is used: "in your cart or at checkout" / "when you book". */
    public static function appliedWhere(Coupon $coupon, Seller $store): string
    {
        return self::usedInCart($coupon, $store) ? 'in your cart or at checkout' : 'when you book';
    }

    /** A coupon for both uses follows the store: a service or lodging store takes bookings. */
    public static function usedInCart(Coupon $coupon, Seller $store): bool
    {
        return match ($coupon->applies_to) {
            CouponAppliesTo::Products => true,
            CouponAppliesTo::Services => false,
            CouponAppliesTo::Both => ($store->businessType() ?? BusinessType::Product)->takesOrders(),
        };
    }

    public static function validUntil(Coupon $coupon): string
    {
        return IstDate::date($coupon->ends_at);
    }

    /** "₹100" for whole rupees, "₹99.50" otherwise. */
    private static function money(?int $paise): string
    {
        $text = Money::fromPaise((int) $paise)->format();

        return str_ends_with($text, '.00') ? substr($text, 0, -3) : $text;
    }
}
