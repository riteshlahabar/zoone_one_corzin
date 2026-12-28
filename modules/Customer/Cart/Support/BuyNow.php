<?php

declare(strict_types=1);

namespace Modules\Customer\Cart\Support;

use App\Actions\Cart\AddToCartAction;
use App\Actions\Cart\KeepInCartAction;
use App\Exceptions\CartLineDeniedException;
use App\Models\Item;
use App\Models\User;

/**
 * Buy Now, wherever it is pressed: the item page, a product card, or either of
 * them once a guest has signed in. The item goes in the basket and checkout
 * opens for its line alone; the rest of the cart and its ticks stay.
 *
 * Leaving checkout without ordering leaves the item in the basket.
 */
final class BuyNow
{
    public function __construct(
        private readonly AddToCartAction $addToCart,
        private readonly KeepInCartAction $keepInCart,
    ) {}

    /**
     * @param  int|null  $quantity  how many more to add, chosen on the item page; null from a card: what is in the cart already, else one
     * @return string the checkout to open
     *
     * @throws CartLineDeniedException
     */
    public function checkoutUrl(User $customer, Item $item, ?int $quantity): string
    {
        $cart = $quantity === null
            ? $this->keepInCart->handle($customer, $item)
            : $this->addToCart->handle($customer, $item, $quantity);

        return route('customer.checkout', ['buy' => $cart->lines->firstWhere('item_id', $item->id)?->id]);
    }
}
