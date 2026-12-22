<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Mail\LoginOtpMail;
use App\Models\PhoneOtp;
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
 * **It returns nothing, like RequestEmailOtpAction.** An unknown number, a
 * number on two accounts, a seller's number and a real customer all end the
 * same way, so the screen can never be used to list who has an account.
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

    public function handle(string $phone, ?string $ip = null): void
    {
        $phone = WhatsAppNumber::tenDigits($phone);
        $user = $phone === null ? null : $this->codes->soleActiveCustomerFor($phone);

        if ($phone === null || $user === null) {
            return;
        }

        // A new code kills every older one for the number.
        $this->codes->supersede($phone);

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        PhoneOtp::query()->create([
            'phone' => $phone,
            'user_id' => $user->id,
            'code_hash' => Hash::make($code),
            'expires_at' => IstDate::now()->addMinutes(self::VALID_MINUTES),
            'requested_ip' => $ip,
        ]);

        if ($this->whatsApp->send($phone, $code, self::VALID_MINUTES)) {
            return;
        }

        $this->byEmail((string) $user->email, $code, (int) $user->id);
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
