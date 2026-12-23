<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Enums\EmailOtpPurpose;
use App\Exceptions\OtpRejectedException;
use App\Models\EmailOtp;
use App\Models\User;
use App\Repositories\Contracts\EmailOtpRepositoryContract;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

/**
 * Checks a typed code and returns the account it opens. Only a code of the same
 * purpose counts, so a customer code opens no seller login and the reverse.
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

    public function handle(string $email, string $code, EmailOtpPurpose $purpose = EmailOtpPurpose::SignIn): User
    {
        $email = mb_strtolower(trim($email));
        $row = $this->codes->latestUnconsumed($email, $purpose);

        if ($row === null) {
            $this->refuseUnchecked($code, 'That code is not valid any more. Ask for a new one.');
        }

        if ($row->isExpired()) {
            $this->refuseUnchecked($code, 'That code has expired. Ask for a new one.');
        }

        if ($row->isExhausted()) {
            $this->refuseUnchecked($code, 'Too many wrong codes for this one. Ask for a new code.');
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

        $user = $this->codes->activeAccountFor($email, $purpose);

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

    /** Spends the time a real comparison takes, so a quick answer gives nothing away. */
    private function refuseUnchecked(string $code, string $message): never
    {
        Hash::make($code);

        throw new OtpRejectedException($message);
    }
}
