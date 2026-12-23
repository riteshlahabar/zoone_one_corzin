<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DeliveryType;
use App\Enums\LedgerHoldStatus;
use App\Enums\OrderStatus;
use App\Enums\RefundRequestStatus;
use App\Models\Concerns\EarnsCommission;
use App\Models\Concerns\HasProductRefunds;
use App\Models\Concerns\HasReviews;
use App\Models\Concerns\StoresRupees;
use App\Observers\OrderLedgerObserver;
use App\Support\Money;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * One order against one store.
 *
 * status and the audit stamps are absent from $fillable on purpose: every move
 * goes through app/Actions/Order, which asks OrderStateMachine first. Nothing
 * may post a status.
 */
#[Fillable([
    'order_number', 'checkout_reference', 'customer_id', 'seller_id', 'delivery_type',
    'items_total_paise', 'delivery_fee_paise', 'grand_total_paise',
    'commission_total_paise', 'seller_payout_paise',
    'gst_total_paise', 'gst_supply', 'seller_gstin',
    'coupon_id', 'coupon_code', 'discount_paise',
    'delivery_name', 'delivery_phone', 'delivery_address_line',
    'delivery_city', 'delivery_pincode', 'delivery_lat', 'delivery_lng',
])]
#[ObservedBy(OrderLedgerObserver::class)]
class Order extends Model
{
    use EarnsCommission;
    use HasProductRefunds;
    use HasReviews;
    use StoresRupees;

    /** When its commission is earned (EarnsCommission). */
    protected const EARNED_AT = 'delivered_at';

    /** Paise attributes and the DECIMAL rupee columns they are stored in. */
    protected const RUPEE_COLUMNS = [
        'items_total_paise' => 'items_total',
        'delivery_fee_paise' => 'delivery_fee',
        'grand_total_paise' => 'grand_total',
        'commission_total_paise' => 'commission_total',
        'seller_payout_paise' => 'seller_payout',
        'gst_total_paise' => 'gst_total',
        'discount_paise' => 'discount',
        // Computed by EarnsCommission::withShown(): empty where nothing was earned.
        'shown_commission_paise' => 'shown_commission',
        // Selected by the order lists (NetOfRefunds::LIST_COLUMNS), not stored.
        'refunded_paise' => 'refunded_rupees',
        'net_commission_paise' => 'net_commission_rupees',
        'net_payout_paise' => 'net_payout_rupees',
    ];

    /**
     * A new order waits on payment before it ever reaches the database. The
     * column default alone is not read back onto a created model, which would
     * leave status null until the row is refreshed.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending_payment',
    ];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'delivery_type' => DeliveryType::class,
            'items_total' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'commission_total' => 'decimal:2',
            'seller_payout' => 'decimal:2',
            'discount' => 'decimal:2',
            'placed_at' => 'datetime',
            'delivered_at' => 'datetime',
            'status_changed_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(OrderLine::class);
    }

    public function statusChangedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'status_changed_by');
    }

    /** Every status change, oldest first — the customer tracking timeline. */
    public function statusEvents(): HasMany
    {
        return $this->hasMany(OrderStatusEvent::class)->orderBy('id');
    }

    /**
     * Every attempt, including the failures: a declined card is part of the
     * order's history, so the retry does not replace it.
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** Requirement 7.1: placed online, not paid, and not cancelled by the unpaid sweep yet. */
    public function canBePaidNow(): bool
    {
        return $this->status === OrderStatus::PendingPayment && filled($this->checkout_reference);
    }

    /** The attempt that paid the order, if any: the first to take money. A second one is extra, on its way back. */
    public function capturedPayment(): HasOne
    {
        // Money taken online; COD cash is not refunded through a gateway.
        return $this->hasOne(Payment::class)->captured()->where('gateway', '!=', Payment::COD)->oldest('paid_at');
    }

    /**
     * The settlement line this order was paid through. hasOne, not hasMany:
     * payout_lines.order_id is unique, so an order settles once.
     */
    public function payoutLine(): HasOne
    {
        return $this->hasOne(PayoutLine::class);
    }

    /** The customer's refund / return requests, oldest first; at most one is open. */
    public function refundRequests(): HasMany
    {
        return $this->hasMany(RefundRequest::class)->orderBy('id');
    }

    /** Wallet rows this order posted itself; a refund request's entry hangs on the request. */
    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(SellerLedgerEntry::class);
    }

    public function itemsTotal(): Money
    {
        return Money::fromPaise((int) $this->items_total_paise);
    }

    /** The seller-funded coupon discount, already inside grand total and payout. */
    public function discount(): Money
    {
        return Money::fromPaise((int) $this->discount_paise);
    }

    public function deliveryFee(): Money
    {
        return Money::fromPaise((int) $this->delivery_fee_paise);
    }

    public function grandTotal(): Money
    {
        return Money::fromPaise((int) $this->grand_total_paise);
    }

    public function commissionTotal(): Money
    {
        return Money::fromPaise((int) $this->commission_total_paise);
    }

    /** What the seller is owed once this order is payout eligible. */
    public function sellerPayout(): Money
    {
        return Money::fromPaise((int) $this->seller_payout_paise);
    }

    public function isPayoutEligible(): bool
    {
        return $this->status->isPayoutEligible();
    }

    /**
     * The number the store should ring about this order: the one the customer
     * typed at checkout, else their profile number. A pickup order may carry
     * neither, so callers still need a fallback for null.
     */
    protected function contactPhone(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->delivery_phone ?: ($this->customer?->phone ?: null));
    }

    /** A pickup order has no delivery address, so no screen should ask for one. */
    public function needsDeliveryAddress(): bool
    {
        return $this->delivery_type !== DeliveryType::Pickup;
    }

    /** The status in words that suit how this order is received. */
    public function statusLabel(): string
    {
        return $this->status->label($this->delivery_type);
    }

    /** Single line for a list cell or a label. Null until the address is set. */
    public function deliveryAddress(): ?string
    {
        $parts = array_filter([
            $this->delivery_address_line,
            $this->delivery_city,
            $this->delivery_pincode,
        ]);

        return $parts === [] ? null : implode(', ', $parts);
    }

    #[Scope]
    protected function status(Builder $query, OrderStatus $status): void
    {
        $query->where('status', $status->value);
    }

    #[Scope]
    protected function forSeller(Builder $query, int $sellerId): void
    {
        $query->where('seller_id', $sellerId);
    }

    #[Scope]
    protected function forCustomer(Builder $query, int $customerId): void
    {
        $query->where('customer_id', $customerId);
    }

    /** The seller's working queue: committed, not yet finished. */
    #[Scope]
    protected function live(Builder $query): void
    {
        $query->whereIn('status', [
            OrderStatus::Accepted->value,
            OrderStatus::Preparing->value,
            OrderStatus::Ready->value,
            OrderStatus::Dispatched->value,
        ]);
    }

    /** Waiting on a seller decision — the badge on the seller sidebar. */
    #[Scope]
    protected function awaitingSeller(Builder $query): void
    {
        $query->where('status', OrderStatus::Placed->value);
    }

    #[Scope]
    protected function payoutEligible(Builder $query): void
    {
        $query->earned();
    }

    /**
     * Past the return window and free to settle: delivered on or before the
     * cutoff, no refund request awaiting a decision, no wallet entry on hold.
     */
    #[Scope]
    protected function clearOfReturnWindow(Builder $query, DateTimeInterface $deliveredBefore): void
    {
        $query->where('delivered_at', '<=', $deliveredBefore)
            ->whereDoesntHave('refundRequests', fn (Builder $q) => $q
                ->where('status', RefundRequestStatus::Pending->value))
            ->whereDoesntHave('ledgerEntries', fn (Builder $q) => $q
                ->where('hold_status', LedgerHoldStatus::OnHold->value));
    }
}
