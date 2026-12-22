<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PhoneOtpPurpose;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A code sent to a mobile number, to sign in or to create an account (see
 * PhoneOtpPurpose). Only the hash is stored, and it is hidden from any JSON.
 * Same shape and limits as EmailOtp. A sign-up code has no user_id.
 */
#[Fillable(['phone', 'purpose', 'user_id', 'code_hash', 'expires_at', 'attempts', 'consumed_at', 'requested_ip'])]
#[Hidden(['code_hash'])]
final class PhoneOtp extends Model
{
    public const MAX_ATTEMPTS = 5;

    protected function casts(): array
    {
        return [
            'purpose' => PhoneOtpPurpose::class,
            'expires_at' => 'datetime',
            'consumed_at' => 'datetime',
            'attempts' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public function isExhausted(): bool
    {
        return $this->attempts >= self::MAX_ATTEMPTS;
    }
}
