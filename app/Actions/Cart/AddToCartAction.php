<?php

declare(strict_types=1);

namespace App\Actions\Cart;

use App\Enums\ItemKind;
use App\Exceptions\CartLineDeniedException;
use App\Models\Cart;
use App\Models\CartLine;
use App\Models\Item;
use App\Models\User;
use App\Repositories\Contracts\CartRepositoryContract;
use App\Support\KycRequirement;
use App\Support\OrderQuantityLimit;
use App\Support\SubscriptionGate;
use Illuminate\Support\Facades\DB;

/**
 * Put an item in the basket. The basket is picked by the item's own store, not
 * by the caller — that is what keeps one cart to one seller without any screen
 * having to know the rule.
 *
 * Adding an item already in the basket raises its quantity; the unique index on
 * (cart_id, item_id) means it could not do anything else.
 */
final class AddToCartAction
{
    use Concerns\LocksTheBaskets;

    public function __construct(private readonly CartRepositoryContract $carts) {}

    /** @throws CartLineDeniedException */
    public function handle(User $customer, Item $item, int $quantity = 1): Cart
    {
        $this->assertQuantity($quantity);
        $this->assertSellable($item);

        $sellerId = (int) $item->seller_id;

        return DB::transaction(function () use ($customer, $item, $quantity, $sellerId): Cart {
            $this->lockBaskets((int) $customer->id);

            $cart = $this->carts->findForStore((int) $customer->id, $sellerId)
                ?? Cart::query()->create([
                    'customer_id' => $customer->id,
                    'seller_id' => $sellerId,
                ]);

            $line = $this->carts->findLine($cart, (int) $item->id);

            $wanted = $quantity + (int) ($line?->quantity ?? 0);

            if (OrderQuantityLimit::exceedsSellerCap($item, $wanted)) {
                throw CartLineDeniedException::overOrderLimit($item, OrderQuantityLimit::for($item));
            }

            if (! $item->hasStockFor($wanted)) {
                throw CartLineDeniedException::notEnoughStock($item);
            }

            // Adding an item ticks it: the customer clearly wants to buy it.
            if ($line === null) {
                $cart->lines()->create([
                    'item_id' => $item->id,
                    'quantity' => $quantity,
                    'selected' => true,
                ]);
            } else {
                $this->assertQuantity((int) $line->quantity + $quantity);

                $line->update(['quantity' => $line->quantity + $quantity, 'selected' => true]);
            }

            // touch(), so "your baskets" can order by the last time one moved.
            $cart->touch();

            return $cart->refresh()->load('lines.item');
        });
    }

    /** @throws CartLineDeniedException */
    private function assertQuantity(int $quantity): void
    {
        if ($quantity < 1 || $quantity > CartLine::MAX_QUANTITY) {
            throw CartLineDeniedException::quantityOutOfRange($quantity);
        }
    }

    /**
     * A service is booked with a date, never bought. Then two separate refusals: a store that may not trade at all, and an item
     * that cannot be sold right now. A store merely closed for the evening is
     * not one of them — a basket is allowed to outlive opening hours, and
     * PlaceOrderAction is where the shutter matters.
     *
     * @throws CartLineDeniedException
     */
    private function assertSellable(Item $item): void
    {
        if ($item->kind === ItemKind::Service) {
            throw CartLineDeniedException::bookedNotBought($item);
        }

        $seller = $item->seller;

        if ($seller === null
            || ! app(KycRequirement::class)->allowsSelling($seller)
            || ! app(SubscriptionGate::class)->allowsSelling((int) $seller->id)) {
            throw CartLineDeniedException::storeNotTrading($seller?->store_name ?? 'This store');
        }

        if (! $item->isSellable()) {
            throw CartLineDeniedException::itemUnavailable($item);
        }
    }
}
