<?php

declare(strict_types=1);

namespace App\Actions\WhatsApp;

use App\Models\WhatsAppMessage;
use App\Repositories\Contracts\WhatsAppMessageRepositoryContract;
use App\Repositories\Contracts\WhatsAppMessageSettingRepositoryContract;
use App\WhatsApp\Contracts\WhatsAppGateway;
use App\WhatsApp\Messages\MessageText;
use App\WhatsApp\Messages\MessageType;
use App\WhatsApp\WhatsAppNumber;

/**
 * Puts one message in the outbox. Called inside the transaction of the change
 * it announces, so a rolled-back order or booking leaves no row behind.
 *
 * Writes nothing while WhatsApp is not set up or the admin switched this
 * message off. A person with no usable mobile number gets a 'skipped' row, so
 * the log shows why nothing went.
 */
final class QueueWhatsAppMessageAction
{
    public function __construct(
        private readonly WhatsAppGateway $gateway,
        private readonly WhatsAppMessageSettingRepositoryContract $settings,
        private readonly WhatsAppMessageRepositoryContract $outbox,
    ) {}

    /** @param  array<string, string>  $values  placeholder => value */
    public function handle(MessageType $type, ?string $phone, array $values, string $dedupeKey, ?string $reference = null): void
    {
        if (! $this->gateway->isConfigured() || ! $this->settings->isEnabled($type)) {
            return;
        }

        $number = WhatsAppNumber::forEngine($phone);

        $this->outbox->queue(
            [
                'message_type' => $type->value,
                'audience' => $type->audience(),
                'reference' => $reference === null ? null : mb_substr($reference, 0, 40),
                'phone' => $number,
                'body' => MessageText::render($this->settings->textFor($type), $values),
                'dedupe_key' => mb_substr($dedupeKey, 0, 120),
            ],
            $number === null ? WhatsAppMessage::SKIPPED : WhatsAppMessage::PENDING,
            $number === null ? 'No mobile number' : null,
        );
    }
}
