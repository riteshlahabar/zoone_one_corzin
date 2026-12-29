<?php

declare(strict_types=1);

namespace App\WhatsApp;

use App\Enums\PhoneOtpPurpose;
use App\Support\LoginCodeText;
use App\WhatsApp\Contracts\WhatsAppGateway;
use App\WhatsApp\Data\SendOutcome;

/**
 * Sends a sign-in or sign-up code on WhatsApp at once — never through the
 * outbox, so the code is never written anywhere. Short timeout, plain yes or
 * no; the same code goes by email either way (see DeliverPhoneOtpAction).
 *
 * "Unknown" (no answer after the request went out) counts as no.
 */
final class LoginCodeSender
{
    public const TIMEOUT_SECONDS = 8;

    public function __construct(private readonly WhatsAppGateway $gateway) {}

    public function send(string $tenDigitPhone, string $code, int $validMinutes, PhoneOtpPurpose $purpose = PhoneOtpPurpose::SignIn): bool
    {
        $number = WhatsAppNumber::forEngine($tenDigitPhone);

        if ($number === null || ! $this->gateway->isConfigured()) {
            return false;
        }

        $text = LoginCodeText::for($purpose, $code, $validMinutes);

        return $this->gateway->send($number, $text, self::TIMEOUT_SECONDS) === SendOutcome::Sent;
    }
}
