<?php

declare(strict_types=1);

namespace App\Actions\Account;

use App\Models\User;

/**
 * Sets a new password on an account the caller has already proved: with a
 * `current_password` rule, or with a mailed password reset code.
 *
 * Separate from UpdateAccountDetailsAction because it is a separate decision:
 * a failed password change must not silently discard a name correction, and a
 * name correction must never be a route to setting a password.
 *
 * The plaintext is handed to the model, whose `password` cast hashes it, so
 * the hash algorithm is configured in one place rather than chosen here.
 */
final class ChangeAccountPasswordAction
{
    public function handle(User $user, string $plainPassword): User
    {
        $user->forceFill(['password' => $plainPassword])->save();

        return $user->refresh();
    }
}
