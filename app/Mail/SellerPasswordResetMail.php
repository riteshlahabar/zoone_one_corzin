<?php

declare(strict_types=1);

namespace App\Mail;

use App\Support\BusinessName;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * A seller's password reset code. Sent at once, never queued, and the code is
 * kept out of the subject — both for the reasons given on LoginOtpMail.
 */
final class SellerPasswordResetMail extends Mailable
{
    public function __construct(
        private readonly string $code,
        private readonly int $validMinutes,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Reset your '.BusinessName::current().' vendor password',
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.seller-password-reset',
            with: [
                'code' => $this->code,
                'validMinutes' => $this->validMinutes,
            ],
        );
    }
}
