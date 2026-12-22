<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\WhatsApp\Messages\MessageType;

/** The admin's changes to message types: on/off and custom text. */
interface WhatsAppMessageSettingRepositoryContract
{
    public function isEnabled(MessageType $type): bool;

    /** The admin's text, else the default. */
    public function textFor(MessageType $type): string;

    /** True when the admin replaced the default text. */
    public function hasCustomText(MessageType $type): bool;

    /** Null body means "use the default text". */
    public function save(MessageType $type, bool $enabled, ?string $body): void;
}
