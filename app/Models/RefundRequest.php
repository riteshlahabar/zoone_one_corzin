<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\RefundReason;
use App\Enums\RefundRequestStatus;
use App\Enums\RefundRequestType;
use App\Exceptions\RefundBlockedException;
use App\Models\Concerns\StoresRupees;
use App\Support\Money;
use App\Support\Refund\RefundQuote;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A customer's refund / return request on one delivered order.
 *
 * status, photo_path, the gateway refund and the decision columns are absent
 * from $fillable on purpose: app/Actions/Refund writes them, so nothing can
 * post a decision.
 */
#[Fillable(['order_id', 'customer_id', 'seller_id', 'request_type', 'reason', 'note'])]
class RefundRequest extends Model
{
    use StoresRupees;

    /** Paise attributes and the DECIMAL rupee columns they are stored in. */
    protected const RUPEE_COLUMNS = [
        'requested_paise' => 'requested_rupees',
        'approved_paise' => 'approved_amount',
    ];

    /** @var array<string, mixed> */
    protected $attributes = [
        'status' => 'pending',
        'request_type' => 'return_refund',
    ];

    protected function casts(): array
    {
        return [
            'status' => RefundRequestStatus::class,
            'request_type' => RefundRequestType::class,
            'reason' => RefundReason::class,
            'approved_amount' => 'decimal:2',
            'decided_at' => 'datetime',
            'refunded_at' => 'datetime',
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

    /** The order lines this request covers (none on requests raised before 11-12-2026). */
    public function lines(): HasMany
    {
        return $this->hasMany(RefundRequestLine::class);
    }

    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function isPending(): bool
    {
        return $this->status === RefundRequestStatus::Pending;
    }

    /**
     * The gateway took this refund but the approval was not finished. Only
     * approving it again may follow, and that sends nothing twice.
     */
    public function isSentButNotRecorded(): bool
    {
        return $this->isPending() && $this->gateway_refund_id !== null;
    }

    public function approvedAmount(): ?Money
    {
        return $this->approved_paise === null ? null : Money::fromPaise((int) $this->approved_paise);
    }

    /**
     * The figure the refund lists show: what was given back once approved, what
     * approving now would give back while pending (RefundQuote, delivery fee
     * included when it ends the order), and else what was asked for.
     */
    public function refundFigure(): ?Money
    {
        if (! $this->isPending()) {
            return $this->approvedAmount() ?? $this->requestedAmount();
        }

        try {
            return RefundQuote::for($this->order, $this)->amount;
        } catch (RefundBlockedException) {
            return $this->requestedAmount(); // it cannot be approved as it stands
        }
    }

    protected function refundFigurePaise(): Attribute
    {
        return Attribute::get(fn (): ?int => $this->refundFigure()?->toPaise());
    }

    /**
     * Sum of the selected lines' snapshots — null when the request has no
     * lines. Reads the repository's withSum alias (requested_paise) if loaded.
     */
    public function requestedAmount(): ?Money
    {
        $paise = $this->getAttribute('requested_paise')
            ?? ($this->relationLoaded('lines') ? $this->lines->sum('amount_paise') : Money::fromDecimal($this->lines()->sum('amount') ?? 0)->toPaise());

        return (int) $paise === 0 ? null : Money::fromPaise((int) $paise);
    }
}
