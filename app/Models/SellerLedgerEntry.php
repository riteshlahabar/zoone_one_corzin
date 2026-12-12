<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\LedgerDirection;
use App\Enums\LedgerEntryType;
use App\Enums\LedgerHoldStatus;
use App\Models\Concerns\StoresRupees;
use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One money event on a store's wallet. Written only by PostLedgerEntryAction
 * and never updated: a wrong row is answered by an adjustment, not an edit.
 * The one exception is hold_status, moved forward only by
 * ReleaseHeldEarningsAction and RecordOrderRefundAction.
 */
#[Fillable([
    'seller_id', 'type', 'direction', 'amount_paise', 'hold_status', 'release_at', 'hold_days',
    'order_id', 'booking_id', 'payout_id', 'withdrawal_request_id', 'note', 'created_by',
])]
class SellerLedgerEntry extends Model
{
    use StoresRupees;

    /** Paise attributes and the DECIMAL rupee columns they are stored in. */
    protected const RUPEE_COLUMNS = [
        'amount_paise' => 'amount',
    ];

    protected function casts(): array
    {
        return [
            'type' => LedgerEntryType::class,
            'direction' => LedgerDirection::class,
            'amount' => 'decimal:2',
            'hold_status' => LedgerHoldStatus::class,
            'release_at' => 'datetime',
            'hold_days' => 'integer',
        ];
    }

    public function isOnHold(): bool
    {
        return $this->hold_status === LedgerHoldStatus::OnHold;
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    /** A completed booking's earning or commission (requirement 8.4). */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Positive for a credit, negative for a debit. */
    public function signed(): Money
    {
        $paise = (int) $this->amount_paise;

        return Money::fromPaise($this->direction === LedgerDirection::Credit ? $paise : -$paise);
    }
}
