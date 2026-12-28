<?php

declare(strict_types=1);

namespace App\Actions\Cart;

use App\Exceptions\CartLineDeniedException;
use App\Models\CartLine;
use App\Models\User;
use App\Repositories\Contracts\CartRepositoryContract;
use App\Support\OrderQuantityLimit;
use Illuminate\Support\Facades\DB;

/**
 * One less of an item: the − on a product card. Taking the last one takes the
 * line out of the basket.
 *
 * Only an item id is given, and it is looked up in this customer's own
 * baskets, so it can never reach anybody else's line.
 */
final class TakeOneFromCartAction
{
    use Concerns\LocksTheBaskets;

    public function __construct(
        private readonly CartRepositoryContract $carts,
        private readonly UpdateCartLineAction $update,
        private readonly RemoveCartLineAction $remove,
    ) {}

    /** @return array{left: int, message: ?string} how many stay in the basket, and what to tell the customer */
    public function handle(User $customer, int $itemId): array
    {
        return DB::transaction(function () use ($customer, $itemId): array {
            $this->lockBaskets((int) $customer->id);

            $line = $this->carts->findLineOfItem($itemId, (int) $customer->id);

            // Already taken out, on another page or phone.
            if ($line === null) {
                return ['left' => 0, 'message' => null];
            }

            $left = (int) $line->quantity - 1;
            $message = null;

            try {
                if ($left > 0) {
                    $this->update->handle($line, $left);
                }
            } catch (CartLineDeniedException $e) {
                // Stock or the seller's limit fell below the basket since. One
                // less is still too many, so go down to what can be bought.
                $left = $this->mostToBuy($line);
                $message = $e->getMessage();

                if ($left > 0) {
                    $this->update->handle($line, $left);
                }
            }

            if ($left > 0) {
                return ['left' => $left, 'message' => $message];
            }

            $this->remove->handle($line);

            return ['left' => 0, 'message' => "{$line->item->name} removed from your cart."];
        });
    }

    private function mostToBuy(CartLine $line): int
    {
        return min(OrderQuantityLimit::for($line->item), $line->item->stock_qty ?? CartLine::MAX_QUANTITY);
    }
}
