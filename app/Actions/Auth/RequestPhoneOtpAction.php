<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Enums\PhoneCodeOutcome;
use App\Enums\PhoneOtpPurpose;
use App\Models\PhoneOtp;
use App\Models\User;
use App\Repositories\Contracts\PhoneOtpRepositoryContract;
use App\Support\IstDate;
use App\WhatsApp\WhatsAppNumber;
use Illuminate\Support\Facades\Hash;

/**
 * Sends a sign-in code for a mobile number: the same code on WhatsApp and to
 * the account's email, every time (owner's decision 29/12/2026).
 *
 * It says what happened (owner's decision 22/12/2026: an unregistered number
 * is told to create an account first). Only Sent creates a code. The purpose
 * says whose login it is, customers' or sellers': a number that only other
 * accounts have reads as NotRegistered, so those accounts stay unseen.
 * Callers must rate-limit every lookup, unknown numbers included, so the
 * answer cannot be harvested in bulk (see ThrottlesPhoneOtpLogin).
 *
 * The code exists in plain text only inside this request: the row keeps the
 * hash, the outbox never sees it, and no log line carries it or the number.
 */
final class RequestPhoneOtpAction
{
    public const VALID_MINUTES = 10;

    public function __construct(
        private readonly PhoneOtpRepositoryContract $codes,
        private readonly DeliverPhoneOtpAction $deliver,
    ) {}

    public function handle(
        string $phone,
        ?string $ip = null,
        PhoneOtpPurpose $purpose = PhoneOtpPurpose::SignIn,
    ): PhoneCodeOutcome {
        $phone = WhatsAppNumber::tenDigits($phone);
        $found = $phone === null ? collect() : $this->codes->accountsWithPhone($phone, $purpose);

        if ($phone === null || $found->isEmpty()) {
            return PhoneCodeOutcome::NotRegistered;
        }

        $active = $found->filter(fn (User $user): bool => $user->canSignIn())->values();

        if ($active->isEmpty()) {
            return PhoneCodeOutcome::SwitchedOff;
        }

        if ($active->count() > 1) {
            return PhoneCodeOutcome::SharedNumber;
        }

        $user = $active->first();

        // A new code kills every older one for the number.
        $this->codes->supersede($phone, $purpose);

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $otp = PhoneOtp::query()->create([
            'phone' => $phone,
            'purpose' => $purpose,
            'user_id' => $user->id,
            'code_hash' => Hash::make($code),
            'expires_at' => IstDate::now()->addMinutes(self::VALID_MINUTES),
            'requested_ip' => $ip,
        ]);

        $this->deliver->handle($otp, $code, (string) $user->email);

        return PhoneCodeOutcome::Sent;
    }
}
