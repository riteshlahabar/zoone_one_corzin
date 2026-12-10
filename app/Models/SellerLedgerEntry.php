<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\LedgerDirection;
use App\Enums\LedgerEntryType;
use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One money event on a store's wallet. Written only by PostLedgerEntryAction
 * and never updated: a wrong row is answered by an adjustment, not an edit.
 */
#[Fillable([
    'seller_id', 'type', 'direction', 'amount_paise',
    'order_id', 'payout_id', 'withdrawal_request_id', 'note', 'created_by',
])]
class SellerLedgerEntry extends Model
{
    protected function casts(): array
    {
        return [
            'type' => LedgerEntryType::class,
            'direction' => LedgerDirection::class,
            'amount_paise' => 'integer',
        ];
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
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
