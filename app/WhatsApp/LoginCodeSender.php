<?php

declare(strict_types=1);

namespace App\WhatsApp;

use App\Support\BusinessName;
use App\WhatsApp\Contracts\WhatsAppGateway;
use App\WhatsApp\Data\SendOutcome;

/**
 * Sends a sign-in code on WhatsApp at once — never through the outbox, so
 * the code is never written anywhere. Short timeout, plain yes or no: on no,
 * the caller sends the code by email instead.
 *
 * "Unknown" (no answer after the request went out) counts as no, so the
 * customer gets the email too rather than waiting on a code that may not come.
 */
final class LoginCodeSender
{
    public const TIMEOUT_SECONDS = 8;

    public function __construct(private readonly WhatsAppGateway $gateway) {}

    public function send(string $tenDigitPhone, string $code, int $validMinutes): bool
    {
        $number = WhatsAppNumber::forEngine($tenDigitPhone);

        if ($number === null || ! $this->gateway->isConfigured()) {
            return false;
        }

        $text = "{$code} is your ".BusinessName::current()." sign-in code. It works for {$validMinutes} minutes. "
            .'Do not share it with anyone, not even our staff.';

        return $this->gateway->send($number, $text, self::TIMEOUT_SECONDS) === SendOutcome::Sent;
    }
}
