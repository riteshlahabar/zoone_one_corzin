<?php

declare(strict_types=1);

namespace App\TableBooking;

use App\Exceptions\TableBookingRefusedException;
use App\Models\CartLine;
use App\Models\Item;
use App\Repositories\Contracts\TableFoodMenuRepositoryContract;
use App\Support\OrderQuantityLimit;

/**
 * Turns the plates the customer asked for into dishes. Only ids and counts
 * come from the browser: every dish must be on the restaurant's menu now and
 * within the seller's limit per order, and every price is read from the
 * catalog here.
 */
final class TableFoodOrder
{
    public function __construct(private readonly TableFoodMenuRepositoryContract $menu) {}

    /**
     * @param  array<int|string, mixed>  $plates  item id => number of plates
     * @param  list<int>  $cartItemIds  dishes that came from the basket
     * @return list<TableDish>
     */
    public function pick(int $sellerId, array $plates, array $cartItemIds = []): array
    {
        $wanted = array_filter($plates, fn (mixed $count): bool => (int) $count > 0);

        if ($wanted === []) {
            throw new TableBookingRefusedException('Add at least one dish to order with your table.', 'dishes');
        }

        $menu = $this->menu->forSeller($sellerId);
        $dishes = [];

        foreach ($wanted as $itemId => $count) {
            $item = $menu->get((int) $itemId);

            if ($item === null) {
                throw new TableBookingRefusedException($this->goneMessage($sellerId, (int) $itemId), 'dishes');
            }

            if (filter_var($count, FILTER_VALIDATE_INT) === false || (int) $count > CartLine::MAX_QUANTITY) {
                throw new TableBookingRefusedException('Order between 1 and '.CartLine::MAX_QUANTITY.' plates of “'.TableDish::nameOf($item).'”.', 'dishes');
            }

            if (OrderQuantityLimit::exceedsSellerCap($item, (int) $count)) {
                throw new TableBookingRefusedException('You can buy at most '.OrderQuantityLimit::for($item).' of “'.TableDish::nameOf($item).'” in one order.', 'dishes');
            }

            if (! $item->hasStockFor((int) $count)) {
                throw new TableBookingRefusedException('Only '.$item->stock_qty.' of “'.TableDish::nameOf($item).'” left. Order fewer plates.', 'dishes');
            }

            $dishes[] = new TableDish($item, (int) $count, in_array((int) $itemId, $cartItemIds, true));
        }

        return $dishes;
    }

    private function goneMessage(int $sellerId, int $itemId): string
    {
        $item = Item::query()->forSeller($sellerId)->whereKey($itemId)->first(['id', 'name', 'unit_label']);

        return $item === null
            ? 'One of the dishes is not on this restaurant’s menu. Please choose from the list.'
            : '“'.TableDish::nameOf($item).'” cannot be ordered right now. Remove it to continue.';
    }
}
