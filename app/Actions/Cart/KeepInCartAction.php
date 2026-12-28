<?php

declare(strict_types=1);

namespace App\Actions\Cart;

use App\Exceptions\CartLineDeniedException;
use App\Models\Cart;
use App\Models\Item;
use App\Models\User;
use App\Repositories\Contracts\CartRepositoryContract;
use Illuminate\Support\Facades\DB;

/**
 * Have an item in the basket, ready to buy: Buy Now on a product card. A card
 * has no quantity to choose, so what is in the basket already is bought as it
 * is, and one is added only when there is none. Pressing it twice therefore
 * buys no more than pressing it once.
 *
 * What was there already is checked again, as if it were added now: the stock,
 * the seller's limit or the store may have changed since. Its tick is left as
 * the customer set it.
 */
final class KeepInCartAction
{
    use Concerns\ChecksItemCanSell;
    use Concerns\LocksTheBaskets;

    public function __construct(
        private readonly CartRepositoryContract $carts,
        private readonly AddToCartAction $add,
        private readonly UpdateCartLineAction $update,
    ) {}

    /** @throws CartLineDeniedException */
    public function handle(User $customer, Item $item): Cart
    {
        return DB::transaction(function () use ($customer, $item): Cart {
            $this->lockBaskets((int) $customer->id);

            $line = $this->carts->findLineOfItem((int) $item->id, (int) $customer->id);

            if ($line === null) {
                return $this->add->handle($customer, $item, 1);
            }

            $this->assertSellable($item);

            return $this->update->handle($line, (int) $line->quantity);
        });
    }
}
