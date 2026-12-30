<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Support\Money;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Thrown when an order cannot be placed. Every reason is a named constructor,
 * so the refusals live in one readable list rather than as strings scattered
 * through PlaceOrderAction, and the checkout screen shows the message as it is.
 */
final class CheckoutBlockedException extends RuntimeException
{
    public static function emptyCart(): self
    {
        return new self('Your basket is empty.');
    }

    public static function nothingSelected(string $storeName): self
    {
        return new self("No products from {$storeName} are ticked. Tick the products you want to buy in your cart.");
    }

    /** The ticks or quantities changed after the checkout page was drawn. */
    public static function selectionChanged(): self
    {
        return new self('Your cart changed since this page opened. Check the products below and place the order again.');
    }

    /**
     * The store deleted a coupon the checkout page had taken off the total.
     *
     * @param  list<string>  $coupons  "CODE from Store"
     */
    public static function couponDeleted(array $coupons, Money $total): self
    {
        $are = count($coupons) === 1 ? 'is' : 'are';

        return new self(Str::plural('Coupon', count($coupons)).' '.Arr::join($coupons, ', ', ' and ')
            ." {$are} no longer available. The total is now {$total->format()}. Check it and place the order again.");
    }

    public static function storeNotTrading(string $storeName): self
    {
        return new self("{$storeName} is closed right now, so this order cannot be placed.");
    }

    /** @param  list<string>  $itemNames */
    public static function itemsUnavailable(array $itemNames): self
    {
        return new self(
            'Untick or remove these in your basket before placing the order: '
            .implode(', ', $itemNames).'.'
        );
    }

    public static function overOrderLimit(string $itemName, int $limit): self
    {
        return new self("You can buy at most {$limit} of {$itemName} in one order. Lower the quantity in your basket to place the order.");
    }

    public static function notEnoughStock(string $itemName, int $left): self
    {
        return new self("Only {$left} of {$itemName} left. Lower the quantity in your basket to place the order.");
    }

    /** Decision #69: each store's own minimum, named, with what is still missing. */
    public static function belowMinimum(Money $minimum, Money $shortfall, string $storeName): self
    {
        return new self(
            "Add {$shortfall->format()} more from {$storeName} to meet the minimum order requirement."
        );
    }

    public static function deliveryNotOffered(string $storeName): self
    {
        return new self("{$storeName} does not offer that way of receiving an order.");
    }

    public static function addressRequired(): self
    {
        return new self('Choose a delivery address before placing the order.');
    }

    /**
     * The address exists but is not this customer's. Refused in the domain and
     * not only in the controller, so no caller can place an order to it.
     */
    public static function addressNotYours(): self
    {
        return new self('That address is not in your address book.');
    }

    /**
     * No commission slab covers this store today, so there is no rate to
     * snapshot onto the lines. A platform misconfiguration, worded for the
     * customer who hits it.
     */
    public static function storeNotReady(string $storeName): self
    {
        return new self("{$storeName} cannot take orders yet. Please try another store.");
    }

    public static function notServiceable(string $storeName, ?string $pincode = null): self
    {
        $where = $pincode !== null && $pincode !== '' ? "pincode {$pincode}" : 'that address';

        return new self("{$storeName} does not deliver to {$where}. Choose an address in an area this store covers, or shop from a store that delivers there.");
    }
}
