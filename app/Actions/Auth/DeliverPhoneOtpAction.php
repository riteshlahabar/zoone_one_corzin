<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Mail\LoginOtpMail;
use App\Models\PhoneOtp;
use App\WhatsApp\LoginCodeSender;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

use function Illuminate\Support\defer;

/**
 * Sends one mobile code both ways (owner, 29/12/2026): on WhatsApp at once,
 * and by email after the response, so the screen never waits for the mail
 * server. Either message works, and neither can stop the other.
 *
 * The plain code lives only in this request's memory: no table, no queue. A
 * failure is logged without the code, the number or the address.
 */
final class DeliverPhoneOtpAction
{
    public function __construct(private readonly LoginCodeSender $whatsApp) {}

    public function handle(PhoneOtp $otp, string $code, string $email): void
    {
        // Set up first and always run, so the email goes whatever WhatsApp does.
        if ($email !== '') {
            defer(fn () => $this->byEmail($otp, $code, $email), always: true);
        }

        if (! $this->whatsApp->send($otp->phone, $code, RequestPhoneOtpAction::VALID_MINUTES, $otp->purpose)) {
            Log::warning('A code could not be sent on WhatsApp.', $this->context($otp));
        }
    }

    private function byEmail(PhoneOtp $otp, string $code, string $email): void
    {
        try {
            Mail::to($email)->send(new LoginOtpMail($code, RequestPhoneOtpAction::VALID_MINUTES, $otp->purpose));
        } catch (Throwable $e) {
            Log::warning('A code could not be sent by email.', [...$this->context($otp), 'error' => $e::class]);
        }
    }

    /** @return array<string, mixed> */
    private function context(PhoneOtp $otp): array
    {
        return ['purpose' => $otp->purpose->value, 'user_id' => $otp->user_id];
    }
}
