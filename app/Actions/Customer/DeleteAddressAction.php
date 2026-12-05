<?php

declare(strict_types=1);

namespace App\Actions\Customer;

use App\Models\Address;
use Illuminate\Support\Facades\DB;

/**
 * Remove an address from the book.
 *
 * Safe to delete outright: an order snapshots the address it was delivered to
 * onto its own columns, so no past order loses its destination — that is the
 * whole reason orders.delivery_* are not a foreign key to this table.
 *
 * Deleting the default promotes the newest of what is left, so the book never
 * ends up with rows but no default for checkout to preselect.
 */
final class DeleteAddressAction
{
    public function __construct(private readonly SetDefaultAddressAction $setDefault) {}

    public function handle(Address $address): void
    {
        DB::transaction(function () use ($address): void {
            $wasDefault = (bool) $address->is_default;
            $customerId = (int) $address->customer_id;

            $address->delete();

            if (! $wasDefault) {
                return;
            }

            $next = Address::query()
                ->forCustomer($customerId)
                ->orderByDesc('id')
                ->first();

            if ($next !== null) {
                $this->setDefault->handle($next);
            }
        });
    }
}
