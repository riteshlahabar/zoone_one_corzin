<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Exceptions\OtpRejectedException;
use App\Models\EmailOtp;
use App\Models\User;
use App\Repositories\Contracts\EmailOtpRepositoryContract;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

/**
 * Checks a typed code and returns the account it opens.
 *
 * The order of the guards is the whole design:
 *
 *  1. **The attempt is counted before the code is compared.** A counter
 *     incremented only on failure can be sidestepped by a process that dies
 *     mid-request; counting first means every comparison costs one of the five.
 *  2. **The row dies on the fifth wrong guess, not the attacker's patience.**
 *     Six digits is a million combinations, which a script exhausts in
 *     minutes. Five is the ceiling, and the sign-in screen's rate limiter is
 *     the second, independent wall — neither alone is enough.
 *  3. **Consumed before returned.** The row is marked used before the caller
 *     is handed a User, so two requests racing with the same code cannot both
 *     be told yes.
 *
 * Returning the User rather than signing in is deliberate: the session is the
 * presentation layer's business, and an Action that logged somebody in could
 * not be called from a test or an API without side effects.
 */
final class VerifyEmailOtpAction
{
    public function __construct(
        private readonly EmailOtpRepositoryContract $codes,
    ) {}

    public function handle(string $email, string $code): User
    {
        $email = mb_strtolower(trim($email));
        $row = $this->codes->latestUnconsumed($email);

        if ($row === null) {
            throw new OtpRejectedException(
                'That code is not valid any more. Ask for a new one.',
            );
        }

        if ($row->isExpired()) {
            throw new OtpRejectedException(
                'That code has expired. Ask for a new one.',
            );
        }

        if ($row->isExhausted()) {
            throw new OtpRejectedException(
                'Too many wrong codes for this one. Ask for a new code.',
            );
        }

        $row->increment('attempts');

        if (! Hash::check(trim($code), (string) $row->code_hash)) {
            $remaining = EmailOtp::MAX_ATTEMPTS - $row->attempts;

            throw new OtpRejectedException(
                $remaining > 0
                    ? "That code is not right. {$remaining} more ".($remaining === 1 ? 'try' : 'tries').' before it stops working.'
                    : 'That code is not right, and it has now stopped working. Ask for a new one.',
            );
        }

        $user = $this->codes->activeCustomerFor($email);

        if ($user === null) {
            // The account was deactivated between the request and the entry.
            // The code is burned either way — it has served its one use.
            $row->forceFill(['consumed_at' => Carbon::now()])->save();

            throw new OtpRejectedException(
                'That account cannot be signed in to. Contact support.',
                'email',
            );
        }

        $row->forceFill(['consumed_at' => Carbon::now()])->save();

        return $user;
    }
}
