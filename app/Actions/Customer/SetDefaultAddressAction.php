<?php

declare(strict_types=1);

namespace App\Actions\Customer;

use App\Models\Address;
use Illuminate\Support\Facades\DB;

/**
 * Make one address the one checkout preselects.
 *
 * is_default is not in Address::$fillable, so this action is the only way the
 * flag moves — and it clears the rest of the book in the same transaction,
 * which is what stops a customer ending up with two defaults and a checkout
 * screen that picks whichever row sorted first.
 */
final class SetDefaultAddressAction
{
    public function handle(Address $address): Address
    {
        return DB::transaction(function () use ($address): Address {
            Address::query()
                ->forCustomer((int) $address->customer_id)
                ->whereKeyNot($address->id)
                ->update(['is_default' => false]);

            $address->forceFill(['is_default' => true])->save();

            return $address->refresh();
        });
    }
}
