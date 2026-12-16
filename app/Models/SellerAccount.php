<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\SellerStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * The seller behind one or more stores (multiple stores, Option A): one login,
 * one set of KYC documents, one GSTIN and one bank account for every store.
 *
 * `status` is the account's KYC approval: an approved account may add stores
 * without sending documents again. Each store keeps its own status for
 * suspension and its own publish switch. Status and the KYC waiver change only
 * through app/Actions/Seller, so neither is fillable.
 */
#[Fillable(['user_id', 'gstin'])]
class SellerAccount extends Model
{
    protected $attributes = [
        'status' => 'pending',
        'kyc_back_sides_waived' => false,
    ];

    protected function casts(): array
    {
        return [
            'status' => SellerStatus::class,
            'kyc_back_sides_waived' => 'boolean',
            'approved_at' => 'datetime',
            'status_changed_at' => 'datetime',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function stores(): HasMany
    {
        return $this->hasMany(Seller::class)->orderBy('id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(SellerDocument::class)->whereNull('seller_documents.seller_id');
    }

    public function bankAccount(): HasOne
    {
        return $this->hasOne(SellerBankAccount::class);
    }

    public function statusChangedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'status_changed_by');
    }

    /** Waiting for the admin's KYC decision: what Pending Approvals lists. */
    #[Scope]
    protected function awaitingApproval(Builder $query): void
    {
        $query->where('status', SellerStatus::Pending->value);
    }

    public function isApproved(): bool
    {
        return $this->status === SellerStatus::Approved;
    }
}
