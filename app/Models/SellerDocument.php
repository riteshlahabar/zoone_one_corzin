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
    /** The label the account history records for a checked paper (SellerPanelAccess reads it back). */
    public const VERIFIED_LABEL = 'Verified';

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

    /** Where the paper stands, as the seller and admin screens both name it. */
    public function statusLabel(): string
    {
        return match (true) {
            $this->isVerified() => self::VERIFIED_LABEL,
            $this->isRejected() => 'Rejected',
            default => 'Awaiting check',
        };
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

    /** Leaves out papers of a type ZooneOne no longer asks for. */
    #[Scope]
    protected function asked(Builder $query): void
    {
        $query->whereIn('seller_documents.type', array_column(SellerDocumentType::asked(), 'value'));
    }

    #[Scope]
    protected function unverified(Builder $query): void
    {
        $query->whereNull('verified_at');
    }
}
