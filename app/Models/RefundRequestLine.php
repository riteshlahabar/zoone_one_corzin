<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\StoresRupees;
use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One order line a refund request covers, with the quantity chosen and the
 * amount snapshot (paid for that qty after coupon, integer paise) taken when it was raised.
 * Written once by RequestRefundAction, never edited.
 */
#[Fillable(['refund_request_id', 'order_line_id', 'qty', 'amount_paise'])]
class RefundRequestLine extends Model
{
    use StoresRupees;

    /** Paise attributes and the DECIMAL rupee columns they are stored in. */
    protected const RUPEE_COLUMNS = [
        'amount_paise' => 'amount',
    ];

    protected function casts(): array
    {
        return [
            'qty' => 'integer',
            'amount' => 'decimal:2',
        ];
    }

    public function refundRequest(): BelongsTo
    {
        return $this->belongsTo(RefundRequest::class);
    }

    public function orderLine(): BelongsTo
    {
        return $this->belongsTo(OrderLine::class);
    }

    public function amount(): Money
    {
        return Money::fromPaise((int) $this->amount_paise);
    }
}
