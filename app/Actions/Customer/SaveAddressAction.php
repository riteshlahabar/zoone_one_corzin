<?php

declare(strict_types=1);

namespace App\Actions\Customer;

use App\Actions\Customer\Data\AddressData;
use App\Models\Address;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Add an address, or correct one already in the book.
 *
 * One action for both, like UpsertItemAction: the fields and the rules are the
 * same, and the only difference is whether a row exists. An existing address
 * must be handed in already scoped to this customer — AddressRepository's
 * findForCustomer() is the only lookup that proves that — and the owner is
 * re-asserted here anyway, so the domain refuses a mismatch on its own.
 *
 * The first address a customer saves becomes their default: checkout has to
 * preselect something, and a book of one has no better candidate.
 */
final class SaveAddressAction
{
    public function handle(User $customer, AddressData $data, ?Address $address = null): Address
    {
        return DB::transaction(function () use ($customer, $data, $address): Address {
            if ($address === null) {
                $address = new Address;
                $address->customer_id = $customer->id;
                $address->is_default = $customer->addresses()->doesntExist();
            } elseif ((int) $address->customer_id !== (int) $customer->id) {
                // Unreachable through a scoped lookup, so reaching it is a
                // caller bug rather than something a customer can do.
                throw new InvalidArgumentException(
                    'An address can only be saved by the customer who owns it.'
                );
            }

            $address->fill($data->toAttributes())->save();

            return $address->refresh();
        });
    }
}
