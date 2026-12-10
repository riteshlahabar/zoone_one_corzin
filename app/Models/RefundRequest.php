<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\RefundReason;
use App\Enums\RefundRequestStatus;
use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A customer's refund / return request on one delivered order.
 *
 * status, photo_path and the decision columns are absent from $fillable on
 * purpose: app/Actions/Refund writes them, so nothing can post a decision.
 */
#[Fillable(['order_id', 'customer_id', 'seller_id', 'reason', 'note'])]
class RefundRequest extends Model
{
    /** @var array<string, mixed> */
    protected $attributes = [
        'status' => 'pending',
    ];

    protected function casts(): array
    {
        return [
            'status' => RefundRequestStatus::class,
            'reason' => RefundReason::class,
            'approved_paise' => 'integer',
            'decided_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function isPending(): bool
    {
        return $this->status === RefundRequestStatus::Pending;
    }

    public function approvedAmount(): ?Money
    {
        return $this->approved_paise === null ? null : Money::fromPaise((int) $this->approved_paise);
    }
}
