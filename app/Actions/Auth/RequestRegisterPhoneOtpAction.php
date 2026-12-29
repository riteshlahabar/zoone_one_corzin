<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Enums\PhoneOtpPurpose;
use App\Models\PhoneOtp;
use App\Repositories\Contracts\PhoneOtpRepositoryContract;
use App\Support\IstDate;
use App\WhatsApp\WhatsAppNumber;
use Illuminate\Support\Facades\Hash;
use InvalidArgumentException;

/**
 * Sends the code that proves a new account's mobile number (owner, 22/12/2026):
 * the same code on WhatsApp and to the email typed on the form, every time, as
 * for sign-in (owner, 29/12/2026). The caller has already checked the details
 * (number and email free) and must rate-limit every call.
 *
 * The code is a sign-up code (Register, or SellerRegister for /seller/register)
 * with no account: it can never sign anybody in, a sign-in code can never
 * create an account, and a customer sign-up code never opens a seller account.
 * Plain text lives only in this request.
 */
final class RequestRegisterPhoneOtpAction
{
    public function __construct(
        private readonly PhoneOtpRepositoryContract $codes,
        private readonly DeliverPhoneOtpAction $deliver,
    ) {}

    public function handle(
        string $phone,
        string $email,
        ?string $ip = null,
        PhoneOtpPurpose $purpose = PhoneOtpPurpose::Register,
    ): void {
        $phone = WhatsAppNumber::tenDigits($phone)
            ?? throw new InvalidArgumentException('A sign-up code needs a valid 10-digit mobile number.');

        $this->codes->supersede($phone, $purpose);

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $otp = PhoneOtp::query()->create([
            'phone' => $phone,
            'purpose' => $purpose,
            'code_hash' => Hash::make($code),
            'expires_at' => IstDate::now()->addMinutes(RequestPhoneOtpAction::VALID_MINUTES),
            'requested_ip' => $ip,
        ]);

        $this->deliver->handle($otp, $code, $email);
    }
}
