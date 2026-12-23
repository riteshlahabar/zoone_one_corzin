<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Enums\PhoneOtpPurpose;
use App\Exceptions\OtpRejectedException;
use App\Models\User;
use App\Repositories\Contracts\PhoneOtpRepositoryContract;
use App\WhatsApp\WhatsAppNumber;

/**
 * Checks a typed mobile sign-in code and returns the account it opens. The
 * code itself is checked and used up by CheckPhoneOtpAction; only a code of
 * the same purpose counts, never one sent to create an account or for the
 * other login. The account's role, number and active flag are read again here.
 */
final class VerifyPhoneOtpAction
{
    public function __construct(
        private readonly CheckPhoneOtpAction $check,
        private readonly PhoneOtpRepositoryContract $codes,
    ) {}

    public function handle(string $phone, string $code, PhoneOtpPurpose $purpose = PhoneOtpPurpose::SignIn): User
    {
        $row = $this->check->handle($phone, $code, $purpose);

        $user = $this->codes->activeAccount((int) $row->user_id, (string) WhatsAppNumber::tenDigits($phone), $purpose);

        if ($user === null) {
            throw new OtpRejectedException('That account cannot be signed in to. Contact support.', 'phone');
        }

        return $user;
    }
}
