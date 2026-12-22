<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** What the admin changed about one message type: on/off and its text. */
#[Fillable(['message_type', 'is_enabled', 'body'])]
final class WhatsAppMessageSetting extends Model
{
    protected $table = 'whatsapp_message_settings';

    protected function casts(): array
    {
        return ['is_enabled' => 'boolean'];
    }
}
