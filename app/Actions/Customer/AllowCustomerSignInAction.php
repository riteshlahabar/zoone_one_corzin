<?php

declare(strict_types=1);

namespace App\Actions\Customer;

use App\Enums\UserRole;
use App\Models\User;
use RuntimeException;

/**
 * Lets a customer whose account was blocked earlier sign in again.
 *
 * One direction only: customers are no longer blocked (owner's rule,
 * 16-12-2026), so nothing here or on a screen can switch `is_active` off.
 * The sign-in checks still read that flag, which is why accounts blocked
 * before the rule need this way back.
 *
 * It refuses a seller or an admin account: those are handled on their own
 * screens, where the consequences are different.
 */
final class AllowCustomerSignInAction
{
    public function handle(User $customer): User
    {
        if ($customer->role !== UserRole::Customer) {
            throw new RuntimeException('Only a customer account can be allowed to sign in from here.');
        }

        $customer->forceFill(['is_active' => true])->save();

        return $customer->refresh();
    }
}
