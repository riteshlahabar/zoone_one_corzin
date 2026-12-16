<?php

declare(strict_types=1);

namespace App\Mail;

use App\Support\BusinessName;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * The six-digit code itself.
 *
 * **Not queued, and not `ShouldQueue`.** The queue is the `database` driver
 * drained by a one-minute cron (CLAUDE.md, hosting constraints), so a queued
 * code would reach the inbox up to a minute after the customer asked for it
 * and sometimes after it had already expired. A login code is the one mail
 * that has to go out inside the request.
 *
 * Neither `Queueable` nor `SerializesModels` is used: there is nothing to
 * serialise, and omitting Queueable is what stops a later `->queue()` call
 * from looking reasonable.
 *
 * The code is passed as a string, never a model: this object exists for the
 * seconds between generation and handing the plaintext to the transport, and
 * the row only ever holds the hash.
 */
final class LoginOtpMail extends Mailable
{
    public function __construct(
        private readonly string $code,
        private readonly int $validMinutes,
    ) {}

    public function envelope(): Envelope
    {
        // The code is deliberately not in the subject. Lock-screen notification
        // previews show subjects, so a code there is readable over a shoulder
        // or off a phone the owner has not unlocked.
        return new Envelope(
            subject: 'Your '.BusinessName::current().' sign-in code',
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.login-otp',
            with: [
                'code' => $this->code,
                'validMinutes' => $this->validMinutes,
            ],
        );
    }
}
