<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\SellerDocumentType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One KYC upload. Stored on the private disk; never served by direct URL.
 *
 * verified_at / rejected_at / rejection_reason are not fillable: only
 * VerifySellerDocumentAction and RejectSellerDocumentAction set them.
 */
#[Fillable(['seller_account_id', 'seller_id', 'type', 'original_name', 'path', 'mime', 'size_bytes'])]
class SellerDocument extends Model
{
    protected function casts(): array
    {
        return [
            'type' => SellerDocumentType::class,
            'size_bytes' => 'integer',
            'verified_at' => 'datetime',
            'rejected_at' => 'datetime',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(SellerAccount::class, 'seller_account_id');
    }

    public function isVerified(): bool
    {
        return $this->verified_at !== null;
    }

    /** Rejected by an admin (rejection_reason says why); the seller re-uploads. */
    public function isRejected(): bool
    {
        return $this->verified_at === null && $this->rejected_at !== null;
    }

    /**
     * A seller may replace or withdraw a paper only while nobody has checked
     * it. Once verified it is the record an approval was granted on, so the
     * panel must not let it be swapped for something else.
     */
    public function isEditable(): bool
    {
        return $this->verified_at === null;
    }

    public function isImage(): bool
    {
        return str_starts_with((string) $this->mime, 'image/');
    }

    public function sizeForHumans(): string
    {
        $bytes = (int) $this->size_bytes;

        return $bytes >= 1048576
            ? round($bytes / 1048576, 1).' MB'
            : max(1, (int) round($bytes / 1024)).' KB';
    }

    #[Scope]
    protected function unverified(Builder $query): void
    {
        $query->whereNull('verified_at');
    }
}
