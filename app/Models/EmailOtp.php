<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\EmailOtpPurpose;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;

/**
 * A mailed login code. Thin: the two Actions own the rules, the repository
 * owns the lookups, and this knows only the shape and the three questions a
 * caller asks of a single row.
 *
 * `code_hash` is hidden so it cannot ride out in a JSON response by accident —
 * the API lane serialises models, and a leaked hash is an offline target.
 */
#[Fillable(['email', 'purpose', 'code_hash', 'expires_at', 'attempts', 'consumed_at', 'requested_ip'])]
#[Hidden(['code_hash'])]
final class EmailOtp extends Model
{
    /** How many wrong guesses a single code tolerates before it dies. */
    public const MAX_ATTEMPTS = 5;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'purpose' => EmailOtpPurpose::class,
            'expires_at' => 'datetime',
            'consumed_at' => 'datetime',
            'attempts' => 'integer',
        ];
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public function isConsumed(): bool
    {
        return $this->consumed_at !== null;
    }

    public function isExhausted(): bool
    {
        return $this->attempts >= self::MAX_ATTEMPTS;
    }

    /** Can this row still be checked against a typed code at all? */
    public function isLive(): bool
    {
        return ! $this->isConsumed() && ! $this->isExpired() && ! $this->isExhausted();
    }
}
