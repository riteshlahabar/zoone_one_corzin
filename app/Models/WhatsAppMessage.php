<?php

declare(strict_types=1);

namespace App\Models;

use App\WhatsApp\Messages\MessageType;
use App\WhatsApp\WhatsAppNumber;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * One outbox row, which is also one line of the admin's log. Thin: the
 * queue and send Actions own the rules, the repository owns the queries.
 * status, attempts and the claim columns are not fillable: only the
 * repository's guarded updates move them.
 */
#[Fillable(['message_type', 'audience', 'reference', 'phone', 'body', 'dedupe_key', 'queued_at', 'available_at'])]
final class WhatsAppMessage extends Model
{
    public const PENDING = 'pending';

    public const SENDING = 'sending';

    public const SENT = 'sent';

    public const FAILED = 'failed';

    public const UNKNOWN = 'unknown';

    public const STALE = 'stale';

    public const SKIPPED = 'skipped';

    protected $table = 'whatsapp_messages';

    /** @var array<string, mixed> */
    protected $attributes = ['status' => self::PENDING, 'attempts' => 0];

    protected function casts(): array
    {
        return [
            'attempts' => 'integer',
            'queued_at' => 'datetime',
            'available_at' => 'datetime',
            'claimed_at' => 'datetime',
            'sent_at' => 'datetime',
        ];
    }

    public function typeLabel(): string
    {
        return MessageType::tryFrom((string) $this->message_type)?->label() ?? (string) $this->message_type;
    }

    public function maskedPhone(): string
    {
        return WhatsAppNumber::masked($this->phone);
    }

    /** Failed, unknown and stale rows may be sent again by the admin. */
    public function canBeResent(): bool
    {
        return $this->phone !== null && in_array($this->status, [self::FAILED, self::UNKNOWN, self::STALE], true);
    }

    public function statusColour(): string
    {
        return match ($this->status) {
            self::SENT => 'success',
            self::PENDING, self::SENDING => 'info',
            self::UNKNOWN, self::STALE, self::SKIPPED => 'warning',
            default => 'danger',
        };
    }
}
