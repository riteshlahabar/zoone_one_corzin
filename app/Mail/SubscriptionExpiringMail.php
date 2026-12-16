<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\SellerSubscription;
use App\Support\BusinessName;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Requirement 6.13: sent 7 days before a store's subscription ends. */
final class SubscriptionExpiringMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly SellerSubscription $subscription,
        public readonly string $storeName,
        public readonly int $graceDays,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: BusinessName::current()." — {$this->storeName}: subscription ends soon");
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.subscription-expiring');
    }
}
