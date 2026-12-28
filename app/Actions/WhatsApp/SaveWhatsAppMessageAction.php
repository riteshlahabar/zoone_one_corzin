<?php

declare(strict_types=1);

namespace App\Actions\WhatsApp;

use App\Repositories\Contracts\WhatsAppMessageSettingRepositoryContract;
use App\WhatsApp\Messages\MessageFields;
use App\WhatsApp\Messages\MessageText;
use App\WhatsApp\Messages\MessageType;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

/**
 * Switches a message on or off and stores its text. The text equal to the
 * default (or blank) is stored as null, so a later change to the default
 * reaches every message the admin never edited.
 */
final class SaveWhatsAppMessageAction
{
    public function __construct(private readonly WhatsAppMessageSettingRepositoryContract $settings) {}

    public function handle(MessageType $type, bool $enabled, ?string $body, ?int $adminId = null): void
    {
        $body = $body === null ? null : trim(str_replace("\r\n", "\n", $body));

        if ($body !== null && MessageText::unknownPlaceholders($body, MessageFields::accepted($type)) !== []) {
            throw new InvalidArgumentException('The text uses a placeholder this message cannot fill.');
        }

        if ($body === '' || $body === $type->defaultText()) {
            $body = null;
        }

        $this->settings->save($type, $enabled, $body);

        Log::info('WhatsApp message setting saved.', [
            'admin_id' => $adminId,
            'message_type' => $type->value,
            'enabled' => $enabled,
            'custom_text' => $body !== null,
        ]);
    }
}
