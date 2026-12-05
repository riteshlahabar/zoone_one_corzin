<?php

declare(strict_types=1);

namespace App\Actions\Customer;

use App\Enums\UserRole;
use App\Models\User;
use RuntimeException;

/**
 * Blocking or unblocking a customer account.
 *
 * It writes `is_active`, which is already the flag every customer door reads:
 * LoginRegister puts it in the credentials themselves, so a blocked account's
 * password opens no session at all, and EnsureCustomer signs out a session that
 * was already open the next time it is used. Nothing further is needed to make
 * a block take effect.
 *
 * It refuses a non-customer account outright. An admin or a seller account is
 * deactivated from its own screen, where the consequences are different — an
 * admin blocking themselves here would lock the panel.
 *
 * No reason column: `users` has none, and inventing one for a field no screen
 * reads would be speculative. The order history is the record of the account.
 */
final class SetCustomerAccessAction
{
    public function handle(User $customer, bool $allowed): User
    {
        if ($customer->role !== UserRole::Customer) {
            throw new RuntimeException(
                'Only a customer account is blocked here. A seller or admin account is deactivated from its own screen.'
            );
        }

        $customer->forceFill(['is_active' => $allowed])->save();

        return $customer->refresh();
    }
}
