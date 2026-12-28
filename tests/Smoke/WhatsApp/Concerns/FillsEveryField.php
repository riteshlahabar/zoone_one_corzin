<?php

declare(strict_types=1);

namespace Tests\Smoke\WhatsApp\Concerns;

use App\Models\WhatsAppMessage;
use App\Repositories\Contracts\WhatsAppMessageSettingRepositoryContract;
use App\WhatsApp\Messages\MessageField;
use App\WhatsApp\Messages\MessageFields;
use App\WhatsApp\Messages\MessageType;

/** Texts that hold every field a message has, one "field=[value]" per line, to read back what was sent. */
trait FillsEveryField
{
    private function writeEveryField(): void
    {
        foreach (MessageType::cases() as $type) {
            app(WhatsAppMessageSettingRepositoryContract::class)->save($type, true, implode("\n", array_map(
                fn (MessageField $field): string => "{$field->value}=[{$field->code()}]",
                MessageFields::for($type),
            )));
        }
    }

    /** @return array<string, string> field => what the newest message of this type said; none may be blank or left as {field} */
    private function sent(MessageType $type): array
    {
        $body = WhatsAppMessage::query()->where('message_type', $type->value)->latest('id')->firstOrFail()->body;
        $this->assertDoesNotMatchRegularExpression('/[{}]|\[\]/', $body, $type->value);
        preg_match_all('/^(\w+)=\[(.+)\]$/m', $body, $lines);
        $this->assertCount(count(MessageFields::for($type)), $lines[1], $type->value);

        return array_combine($lines[1], $lines[2]);
    }

    /** Every message about this subject went out in the test, and each filled all it has. */
    private function assertEveryMessageWasFilled(string $subject): void
    {
        foreach (MessageType::cases() as $type) {
            if ($type->subject() === $subject) {
                $this->sent($type);
            }
        }
    }
}
