<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Enums\PhoneCodeOutcome;
use App\Enums\PhoneOtpPurpose;
use App\Mail\LoginOtpMail;
use App\Models\PhoneOtp;
use App\Models\User;
use App\Repositories\Contracts\PhoneOtpRepositoryContract;
use App\Support\IstDate;
use App\WhatsApp\LoginCodeSender;
use App\WhatsApp\WhatsAppNumber;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Sends a sign-in code for a mobile number: on WhatsApp first, and to the
 * account's email when WhatsApp cannot take it (owner's decision 21/12).
 *
 * It says what happened (owner's decision 22/12/2026: an unregistered number
 * is told to create an account first). Only Sent creates a code. The purpose
 * says whose login it is, customers' or sellers': a number that only other
 * accounts have reads as NotRegistered, so those accounts stay unseen.
 * Callers must rate-limit every lookup, unknown numbers included, so the
 * answer cannot be harvested in bulk (see ThrottlesPhoneOtpLogin).
 *
 * The code exists in plain text only inside this call: the row keeps the
 * hash, the outbox never sees it, and no log line carries it or the number.
 */
final class RequestPhoneOtpAction
{
    public const VALID_MINUTES = 10;

    public function __construct(
        private readonly PhoneOtpRepositoryContract $codes,
        private readonly LoginCodeSender $whatsApp,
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

        PhoneOtp::query()->create([
            'phone' => $phone,
            'purpose' => $purpose,
            'user_id' => $user->id,
            'code_hash' => Hash::make($code),
            'expires_at' => IstDate::now()->addMinutes(self::VALID_MINUTES),
            'requested_ip' => $ip,
        ]);

        if (! $this->whatsApp->send($phone, $code, self::VALID_MINUTES, $purpose)) {
            $this->byEmail((string) $user->email, $code, (int) $user->id);
        }

        return PhoneCodeOutcome::Sent;
    }

    private function byEmail(string $email, string $code, int $userId): void
    {
        if ($email === '') {
            return;
        }

        try {
            Mail::to($email)->send(new LoginOtpMail($code, self::VALID_MINUTES));
        } catch (Throwable $e) {
            Log::warning('Mobile sign-in code: WhatsApp and email both failed.', [
                'user_id' => $userId,
                'error' => $e::class,
            ]);
        }
    }
}
