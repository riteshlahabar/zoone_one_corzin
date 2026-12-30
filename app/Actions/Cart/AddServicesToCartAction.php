<?php

declare(strict_types=1);

namespace App\Actions\Cart;

use App\Models\CartService;
use App\Models\Item;

/**
 * Puts services in a customer's cart, after the ones already there. Adding
 * one twice is not an error: insertOrIgnore() rides the unique index, so two
 * quick taps cannot write two rows.
 *
 * The caller passes ids it read through the public lookup of bookable
 * services, and knows which may be booked together (ServiceBundler).
 */
final class AddServicesToCartAction
{
    /** @param list<int> $serviceIds in the order to keep them */
    public function handle(int $customerId, array $serviceIds): void
    {
        if ($serviceIds === []) {
            return;
        }

        // A guest's list may name one the shop has deleted since.
        $there = Item::query()->whereKey($serviceIds)->pluck('id')->all();
        $now = now();

        CartService::query()->insertOrIgnore(array_map(fn (int $id): array => [
            'customer_id' => $customerId,
            'item_id' => $id,
            'created_at' => $now,
            'updated_at' => $now,
        ], array_values(array_intersect($serviceIds, $there))));
    }
}
