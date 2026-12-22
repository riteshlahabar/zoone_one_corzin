<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Enums\PhoneOtpPurpose;
use App\Mail\LoginOtpMail;
use App\Models\PhoneOtp;
use App\Repositories\Contracts\PhoneOtpRepositoryContract;
use App\Support\IstDate;
use App\WhatsApp\LoginCodeSender;
use App\WhatsApp\WhatsAppNumber;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use InvalidArgumentException;
use Throwable;

/**
 * Sends the code that proves a new account's mobile number (owner, 22/12/2026):
 * on WhatsApp, or to the email typed on the form when WhatsApp cannot take it,
 * the same fallback as sign-in. The caller has already checked the details
 * (number and email free) and must rate-limit every call.
 *
 * The code is a sign-up code (Register, or SellerRegister for /seller/register)
 * with no account: it can never sign anybody in, a sign-in code can never
 * create an account, and a customer sign-up code never opens a seller account.
 * Plain text lives only here.
 */
final class RequestRegisterPhoneOtpAction
{
    public function __construct(
        private readonly PhoneOtpRepositoryContract $codes,
        private readonly LoginCodeSender $whatsApp,
    ) {}

    public function handle(
        string $phone,
        string $fallbackEmail,
        ?string $ip = null,
        PhoneOtpPurpose $purpose = PhoneOtpPurpose::Register,
    ): void {
        $phone = WhatsAppNumber::tenDigits($phone)
            ?? throw new InvalidArgumentException('A sign-up code needs a valid 10-digit mobile number.');

        $this->codes->supersede($phone, $purpose);

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        PhoneOtp::query()->create([
            'phone' => $phone,
            'purpose' => $purpose,
            'code_hash' => Hash::make($code),
            'expires_at' => IstDate::now()->addMinutes(RequestPhoneOtpAction::VALID_MINUTES),
            'requested_ip' => $ip,
        ]);

        if (! $this->whatsApp->send($phone, $code, RequestPhoneOtpAction::VALID_MINUTES, $purpose)) {
            $this->byEmail($fallbackEmail, $code);
        }
    }

    private function byEmail(string $email, string $code): void
    {
        if ($email === '') {
            return;
        }

        try {
            Mail::to($email)->send(new LoginOtpMail($code, RequestPhoneOtpAction::VALID_MINUTES));
        } catch (Throwable $e) {
            Log::warning('Sign-up code: WhatsApp and email both failed.', ['error' => $e::class]);
        }
    }
}
