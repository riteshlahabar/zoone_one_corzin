<?php

declare(strict_types=1);

namespace App\Actions\WhatsApp;

use App\Models\WhatsAppMessage;
use App\Repositories\Contracts\WhatsAppMessageRepositoryContract;
use App\Repositories\Contracts\WhatsAppMessageSettingRepositoryContract;
use App\WhatsApp\Contracts\WhatsAppGateway;
use App\WhatsApp\Messages\MessageFields;
use App\WhatsApp\Messages\MessageText;
use App\WhatsApp\Messages\MessageType;
use App\WhatsApp\WhatsAppNumber;

/**
 * Puts one message in the outbox. Called inside the transaction of the change
 * it announces, so a rolled-back order or booking leaves no row behind. Once
 * that transaction commits, the message goes out right after the response
 * (SendWhatsAppMessagesNowAction); the scheduler is only the backup.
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
        private readonly SendWhatsAppMessagesNowAction $sendNow,
    ) {}

    /** @param  array<string, string>  $values  field => value; a blank or missing one is sent as a plain word */
    public function handle(MessageType $type, ?string $phone, array $values, string $dedupeKey, ?string $reference = null): void
    {
        if (! $this->gateway->isConfigured() || ! $this->settings->isEnabled($type)) {
            return;
        }

        $number = WhatsAppNumber::forEngine($phone);
        $key = mb_substr($dedupeKey, 0, 120);

        $this->outbox->queue(
            [
                'message_type' => $type->value,
                'audience' => $type->audience(),
                'reference' => $reference === null ? null : mb_substr($reference, 0, 40),
                'phone' => $number,
                'body' => MessageText::render(
                    MessageFields::withNewNames($type, $this->settings->textFor($type)),
                    MessageFields::complete($type, $values),
                ),
                'dedupe_key' => $key,
            ],
            $number === null ? WhatsAppMessage::SKIPPED : WhatsAppMessage::PENDING,
            $number === null ? 'No mobile number' : null,
        );

        if ($number !== null) {
            $this->sendNow->afterCommit($key);
        }
    }
}
