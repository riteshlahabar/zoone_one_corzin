<?php

declare(strict_types=1);

namespace App\Mail;

use App\Support\BusinessName;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Proves the SMTP row actually works before an operator relies on it for OTP.
 *
 * Deliberately **not** queued. A queued test would report success the moment
 * the job was written to the `jobs` table, which says nothing about whether
 * the credentials authenticate — and on shared hosting the cron that drains
 * the queue runs up to a minute later. The point of the button is the SMTP
 * handshake, so it happens in the request and its failure reaches the screen.
 */
final class TestMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly string $host,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: BusinessName::current().' — mail settings test',
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.test',
            with: ['host' => $this->host],
        );
    }
}
