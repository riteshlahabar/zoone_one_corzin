<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Actions\Account\ChangeAccountPasswordAction;
use App\Actions\Account\SignOutOtherSessionsAction;
use App\Exceptions\OtpRejectedException;
use App\Repositories\Contracts\SellerPasswordResetRepositoryContract;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Checks a mailed reset code and changes the password, in one step, so there
 * is no "code accepted" state for a browser to claim.
 *
 * Every refusal is the same sentence. "Three tries left" or "expired" would
 * only ever be said about an address that has an account.
 *
 * Only the password and remember_token are written: a reset cannot reactivate
 * an account or move a store out of review.
 */
final class ResetSellerPasswordAction
{
    /** Wrong guesses one code tolerates before it stops working. */
    public const MAX_ATTEMPTS = 5;

    public function __construct(
        private readonly SellerPasswordResetRepositoryContract $resets,
        private readonly ChangeAccountPasswordAction $changePassword,
        private readonly SignOutOtherSessionsAction $signOutSessions,
    ) {}

    /** @throws OtpRejectedException */
    public function handle(string $email, string $code, string $newPassword, string $currentSessionId): void
    {
        $seller = $this->resets->activeSellerFor($email);

        if ($seller === null) {
            $this->refuseUnmatched($code);
        }

        $this->resets->exclusively($seller, function () use ($seller, $code): void {
            $hash = $this->resets->hashForAttempt($seller, self::MAX_ATTEMPTS);

            if ($hash === null) {
                $this->refuseUnmatched($code);
            }

            if (! Hash::check($code, $hash)) {
                $this->refuse();
            }

            // Used up before the password changes, so it can never work twice.
            $this->resets->forgetCode($seller);
        });

        DB::transaction(function () use ($seller, $newPassword, $currentSessionId): void {
            $this->signOutSessions->handle(
                $this->changePassword->handle($seller, $newPassword),
                $currentSessionId,
            );
        });
    }

    /** Spends the time a real comparison takes, so a quick answer gives nothing away. */
    private function refuseUnmatched(string $code): never
    {
        Hash::make($code);

        $this->refuse();
    }

    private function refuse(): never
    {
        throw new OtpRejectedException(
            'That code is wrong or no longer valid. Check the latest email, or go back and ask for a new code.',
        );
    }
}
