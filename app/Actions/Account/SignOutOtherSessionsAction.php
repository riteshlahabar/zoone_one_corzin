<?php

declare(strict_types=1);

namespace App\Actions\Account;

use App\Models\User;
use App\Repositories\Contracts\AccountSessionRepositoryContract;
use Illuminate\Support\Str;

/**
 * Ends every signed-in session of an account except the one making the
 * request. The caller has already proved who is asking: with a
 * `current_password` rule, or with a mailed password reset code.
 *
 * Two things happen, because a session row is not the only way back in:
 *   - the other `sessions` rows are deleted, which signs those browsers out
 *     on their next request;
 *   - remember_token is rotated, so a "remember me" cookie on another device
 *     cannot quietly sign it back in.
 */
final class SignOutOtherSessionsAction
{
    public function __construct(private readonly AccountSessionRepositoryContract $sessions) {}

    /** @return int how many other sessions were ended */
    public function handle(User $user, string $currentSessionId): int
    {
        $ended = $this->sessions->deleteOthers((int) $user->id, $currentSessionId);

        $user->forceFill(['remember_token' => Str::random(60)])->save();

        return $ended;
    }
}
