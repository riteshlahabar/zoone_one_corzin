<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\PhoneOtpPurpose;

/**
 * The sentence that carries a code, by what the code is for. WhatsApp and
 * email both read it from here, so the two messages always say the same.
 */
final class LoginCodeText
{
    public static function for(PhoneOtpPurpose $purpose, string $code, int $validMinutes): string
    {
        $business = BusinessName::current();

        return match ($purpose) {
            PhoneOtpPurpose::Register => "{$code} is your {$business} code to create your account. It expires in {$validMinutes} minutes.",
            PhoneOtpPurpose::SellerRegister => "{$code} is your {$business} code to register your store. It expires in {$validMinutes} minutes.",
            PhoneOtpPurpose::SignIn, PhoneOtpPurpose::SellerSignIn => "{$code} is your {$business} sign-in code. It works for {$validMinutes} minutes. "
                .'Do not share it with anyone, not even our staff.',
        };
    }
}
