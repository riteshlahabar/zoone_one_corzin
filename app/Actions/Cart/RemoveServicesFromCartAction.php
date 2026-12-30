<?php

declare(strict_types=1);

namespace App\Actions\Cart;

use App\Models\CartService;

/**
 * Takes services out of a customer's cart: removed, booked, or no longer
 * bookable. An id that is not in this customer's own cart matches nothing.
 */
final class RemoveServicesFromCartAction
{
    /** @param list<int> $serviceIds */
    public function handle(int $customerId, array $serviceIds): void
    {
        if ($serviceIds !== []) {
            CartService::query()->forCustomer($customerId)->whereIn('item_id', $serviceIds)->delete();
        }
    }
}
