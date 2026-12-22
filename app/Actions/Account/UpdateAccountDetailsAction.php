<?php

declare(strict_types=1);

namespace App\Actions\Account;

use App\Actions\Account\Data\AccountDetailsData;
use App\Models\User;

/**
 * An account holder correcting their own name, login email or phone.
 *
 * Shared by both panels on purpose: an admin editing their own profile is the
 * same use case as a seller editing theirs. An admin editing *somebody else's*
 * account is not, and does not belong here.
 *
 * A shop's staff user is left as it is: its name, email and phone are the
 * account owner's to change (App\Actions\SellerStaff\UpdateStaffAction).
 */
final class UpdateAccountDetailsAction
{
    public function handle(User $user, AccountDetailsData $data): User
    {
        if ($user->isSellerStaff()) {
            return $user;
        }

        $user->update($data->toAttributes());

        return $user->refresh();
    }
}
