<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\WhatsAppMessageSetting;
use App\Repositories\Contracts\WhatsAppMessageSettingRepositoryContract;
use App\WhatsApp\Messages\MessageType;
use Illuminate\Support\Collection;

/**
 * Reads the whole (small) table once per request. A missing row means the
 * message is on with its default text.
 */
final class WhatsAppMessageSettingRepository implements WhatsAppMessageSettingRepositoryContract
{
    /** @var Collection<string, WhatsAppMessageSetting>|null */
    private ?Collection $rows = null;

    public function isEnabled(MessageType $type): bool
    {
        return $this->row($type)?->is_enabled ?? true;
    }

    public function textFor(MessageType $type): string
    {
        $body = $this->row($type)?->body;

        return $body === null || trim($body) === '' ? $type->defaultText() : $body;
    }

    public function hasCustomText(MessageType $type): bool
    {
        $body = $this->row($type)?->body;

        return $body !== null && trim($body) !== '';
    }

    public function save(MessageType $type, bool $enabled, ?string $body): void
    {
        WhatsAppMessageSetting::query()->updateOrCreate(
            ['message_type' => $type->value],
            ['is_enabled' => $enabled, 'body' => $body],
        );

        $this->rows = null;
    }

    private function row(MessageType $type): ?WhatsAppMessageSetting
    {
        $this->rows ??= WhatsAppMessageSetting::query()->get()->keyBy('message_type');

        return $this->rows->get($type->value);
    }
}
