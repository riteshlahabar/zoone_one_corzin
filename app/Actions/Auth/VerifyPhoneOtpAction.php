<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Exceptions\OtpRejectedException;
use App\Models\PhoneOtp;
use App\Models\User;
use App\Repositories\Contracts\PhoneOtpRepositoryContract;
use App\Support\IstDate;
use App\WhatsApp\WhatsAppNumber;
use Illuminate\Support\Facades\Hash;

/**
 * Checks a typed mobile code and returns the account it opens. Same guard
 * order as VerifyEmailOtpAction: the attempt is counted before the compare,
 * five wrong guesses kill the code, and it is consumed before the User is
 * returned, so two racing requests cannot both get in.
 */
final class VerifyPhoneOtpAction
{
    public function __construct(private readonly PhoneOtpRepositoryContract $codes) {}

    public function handle(string $phone, string $code): User
    {
        $phone = (string) WhatsAppNumber::tenDigits($phone);
        $row = $phone === '' ? null : $this->codes->latestUnconsumed($phone);

        if ($row === null) {
            throw new OtpRejectedException('That code is not valid any more. Ask for a new one.');
        }

        if ($row->isExpired()) {
            throw new OtpRejectedException('That code has expired. Ask for a new one.');
        }

        if ($row->isExhausted()) {
            throw new OtpRejectedException('Too many wrong codes for this one. Ask for a new code.');
        }

        $row->increment('attempts');

        if (! Hash::check(trim($code), (string) $row->code_hash)) {
            $left = PhoneOtp::MAX_ATTEMPTS - $row->attempts;

            throw new OtpRejectedException($left > 0
                ? "That code is not right. {$left} more ".($left === 1 ? 'try' : 'tries').' before it stops working.'
                : 'That code is not right, and it has now stopped working. Ask for a new one.');
        }

        $row->forceFill(['consumed_at' => IstDate::now()])->save();

        $user = $this->codes->activeCustomer((int) $row->user_id, $phone);

        if ($user === null) {
            throw new OtpRejectedException('That account cannot be signed in to. Contact support.', 'phone');
        }

        return $user;
    }
}
