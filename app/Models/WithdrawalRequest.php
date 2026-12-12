<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\WithdrawalStatus;
use App\Models\Concerns\StoresRupees;
use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A store asking to be paid out of its wallet. status and the decision
 * columns are not fillable: ApproveWithdrawalAction and
 * RejectWithdrawalAction are their only writers.
 */
#[Fillable(['seller_id', 'amount_paise', 'requested_by'])]
class WithdrawalRequest extends Model
{
    use StoresRupees;

    /** Paise attributes and the DECIMAL rupee columns they are stored in. */
    protected const RUPEE_COLUMNS = [
        'amount_paise' => 'amount',
    ];

    /** @var array<string, mixed> */
    protected $attributes = [
        'status' => 'pending',
    ];

    protected function casts(): array
    {
        return [
            'status' => WithdrawalStatus::class,
            'amount' => 'decimal:2',
            'decided_at' => 'datetime',
        ];
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function amount(): Money
    {
        return Money::fromPaise((int) $this->amount_paise);
    }
}
