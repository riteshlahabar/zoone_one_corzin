<?php

declare(strict_types=1);

namespace App\Mail;

use App\Enums\PhoneOtpPurpose;
use App\Support\BusinessName;
use App\Support\LoginCodeText;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * The six-digit code itself, in the same sentence WhatsApp sends for that
 * purpose (LoginCodeText). A code asked for by email is a sign-in code.
 *
 * **Not queued, and not `ShouldQueue`.** The queue is the `database` driver
 * drained by a one-minute cron (CLAUDE.md, hosting constraints), so a queued
 * code would reach the inbox up to a minute after the customer asked for it
 * and sometimes after it had already expired — and its plain digits would sit
 * in the jobs table meanwhile. A login code goes out inside the request, or
 * right after its response with defer().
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
        private readonly PhoneOtpPurpose $purpose = PhoneOtpPurpose::SignIn,
    ) {}

    public function envelope(): Envelope
    {
        // The code is deliberately not in the subject. Lock-screen notification
        // previews show subjects, so a code there is readable over a shoulder
        // or off a phone the owner has not unlocked.
        return new Envelope(
            subject: 'Your '.BusinessName::current().' code',
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.login-otp',
            with: [
                'text' => LoginCodeText::for($this->purpose, $this->code, $this->validMinutes),
            ],
        );
    }
}
