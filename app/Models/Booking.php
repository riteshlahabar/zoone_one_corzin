<?php

declare(strict_types=1);

namespace App\Models;

use App\Booking\BookingPaymentPosition;
use App\Enums\BookingEventKind;
use App\Enums\BookingStatus;
use App\Enums\ItemKind;
use App\Enums\ServiceLocation;
use App\Enums\ServicePriceType;
use App\Models\Concerns\EarnsCommission;
use App\Models\Concerns\HasReviews;
use App\Models\Concerns\HasSeveralServices;
use App\Models\Concerns\StoresRupees;
use App\Support\IstDate;
use App\Support\Money;
use App\Support\ServiceDuration;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A service booking between one customer and one provider.
 *
 * Status, the status stamps and the reschedule trio are NOT fillable: they
 * move only through app/Actions/Booking, which asks BookingStateMachine first.
 * Everything fillable is the snapshot PlaceBookingAction writes once. With
 * several services the names, durations and money are those of all of them
 * together, and service_item_id is the first (HasSeveralServices).
 */
#[Fillable([
    'reference', 'customer_id', 'seller_id', 'service_item_id', 'package_item_id',
    'location', 'address_id', 'contact_phone', 'address_text', 'service_pincode',
    'starts_at', 'ends_at', 'service_name', 'package_name',
    'duration_min_minutes', 'duration_max_minutes',
    'price_paise', 'visit_fee_paise', 'total_paise', 'payment_method',
    'answers', 'notes', 'coupon_id', 'coupon_code', 'discount_paise',
    'commission_slab_id', 'commission_rate_bps', 'commission_paise', 'seller_payout_paise',
])]
class Booking extends Model
{
    use EarnsCommission;
    use HasReviews;
    use HasSeveralServices;
    use StoresRupees;

    /** When its commission is earned (EarnsCommission). */
    protected const EARNED_AT = 'completed_at';

    /** Paise attributes and the DECIMAL rupee columns they are stored in. */
    protected const RUPEE_COLUMNS = [
        'proposed_price_paise' => 'proposed_price',
        'price_paise' => 'price',
        'visit_fee_paise' => 'visit_fee',
        'total_paise' => 'total',
        'discount_paise' => 'discount',
        'commission_paise' => 'commission',
        'seller_payout_paise' => 'seller_payout',
        // Computed by EarnsCommission::withShown(): empty where nothing was earned.
        'shown_commission_paise' => 'shown_commission',
        'shown_payout_paise' => 'shown_payout',
    ];

    public const PRICE_ON_QUOTATION = 'Price on quotation';

    public const PAY_AFTER_SERVICE = 'pay_after_service';

    /** Requirement 7.1: paid online when booking. */
    public const PAY_ONLINE = 'online';

    /** @var array<string, mixed> */
    protected $attributes = [
        'status' => 'awaiting_provider',
        'payment_method' => self::PAY_AFTER_SERVICE,
    ];

    protected function casts(): array
    {
        return [
            'status' => BookingStatus::class,
            'location' => ServiceLocation::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'reschedule_starts_at' => 'datetime',
            'proposed_starts_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'answers' => 'array',
            'price' => 'decimal:2',
            'visit_fee' => 'decimal:2',
            'total' => 'decimal:2',
            'discount' => 'decimal:2',
            'duration_min_minutes' => 'integer',
            'duration_max_minutes' => 'integer',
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

    public function service(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'service_item_id');
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'package_item_id');
    }

    /** Its wallet row, posted on completion: an earning, or commission due. */
    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(SellerLedgerEntry::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(BookingEvent::class)->orderBy('id');
    }

    /** The service's own review; the shop's is the other row in reviews(). */
    public function review(): HasOne
    {
        return $this->hasOne(Review::class)->whereNotNull('item_id');
    }

    /** Completed, and its customer has not reviewed the service yet. */
    public function awaitsReview(): bool
    {
        return $this->status === BookingStatus::Completed && $this->review === null;
    }

    /** The status line for the customer, with the invitation to review. */
    public function customerHint(): string
    {
        return $this->status->hint().($this->awaitsReview() ? ' Share your experience with the provider.' : '');
    }

    public function price(): Money
    {
        return Money::fromPaise($this->price_paise);
    }

    public function visitFee(): Money
    {
        return Money::fromPaise($this->visit_fee_paise);
    }

    /** The seller's coupon discount, already taken off total(). */
    public function discount(): Money
    {
        return Money::fromPaise((int) $this->discount_paise);
    }

    /** The amount due after service: price + visit fee − coupon discount. */
    public function total(): Money
    {
        return Money::fromPaise($this->total_paise);
    }

    public function duration(): ServiceDuration
    {
        return new ServiceDuration($this->duration_min_minutes, $this->duration_max_minutes);
    }

    /** The provider's proposed price, if the proposal changes it. */
    public function proposedPrice(): ?Money
    {
        return $this->proposed_price_paise === null ? null : Money::fromPaise((int) $this->proposed_price_paise);
    }

    /** The booked day (IST) has not come yet. Any time on the day itself is fine. */
    public function isBeforeServiceDay(): bool
    {
        return IstDate::forInput($this->starts_at) > IstDate::forInput(IstDate::today());
    }

    public function hasPendingReschedule(): bool
    {
        return $this->reschedule_starts_at !== null;
    }

    /** Cancelled, and the provider did it (ProviderCancelBookingAction's event). */
    public function cancelledByProvider(): bool
    {
        return $this->status === BookingStatus::Cancelled
            && $this->events->contains(fn (BookingEvent $event): bool => $event->kind === BookingEventKind::ProviderCancelled);
    }

    /** The status chip text, naming the provider when it cancelled. */
    public function statusLabel(): string
    {
        return $this->cancelledByProvider() ? 'Cancelled by provider' : $this->status->label();
    }

    /** @return list<array{label: string, answer: string}> */
    public function answerList(): array
    {
        return array_values(array_filter(
            (array) $this->answers,
            fn (mixed $row): bool => is_array($row) && isset($row['label'], $row['answer']),
        ));
    }

    #[Scope]
    protected function forCustomer(Builder $query, int $customerId): void
    {
        $query->where('customer_id', $customerId);
    }

    #[Scope]
    protected function forSeller(Builder $query, int $sellerId): void
    {
        $query->where('seller_id', $sellerId);
    }

    /** @param list<BookingStatus> $statuses */
    #[Scope]
    protected function inStatuses(Builder $query, array $statuses): void
    {
        $query->whereIn('status', array_map(fn (BookingStatus $s): string => $s->value, $statuses));
    }

    /** Requirement 7.1: how this booking is paid, in the customer's words. */
    public function paymentMethodLabel(): string
    {
        return $this->payment_method === self::PAY_ONLINE ? 'Online payment' : 'Pay after service';
    }

    /** The same words for a table or export column, `payment_label`. */
    protected function paymentLabel(): Attribute
    {
        return Attribute::get(fn (): string => $this->paymentMethodLabel());
    }

    public function paymentStatusLabel(): string
    {
        return BookingPaymentPosition::of($this)->label();
    }

    /** A quotation service's booking whose price the customer has not accepted yet. */
    public function isAwaitingPrice(): bool
    {
        return (int) $this->price_paise === 0 && (bool) $this->service?->isQuotationOnly();
    }

    /** The same rule as isAwaitingPrice(), for a query. */
    #[Scope]
    protected function awaitingPrice(Builder $query): void
    {
        $query->where('price', 0)->whereHas('service', fn (Builder $service) => $service
            ->where('kind', ItemKind::Service->value)
            ->where('price_type', ServicePriceType::Quotation->value));
    }

    protected function priceLabel(): Attribute
    {
        return Attribute::get(fn (): string => $this->isAwaitingPrice() ? self::PRICE_ON_QUOTATION : $this->price()->format());
    }

    protected function totalLabel(): Attribute
    {
        return Attribute::get(fn (): string => $this->isAwaitingPrice() ? self::PRICE_ON_QUOTATION : $this->total()->format());
    }

    /** status_reason holds the provider's note while a proposal waits for the customer. */
    public function statusReasonLabel(): string
    {
        return match (true) {
            $this->status !== BookingStatus::AwaitingCustomer => 'Reason',
            (bool) $this->service?->isQuotationOnly() => 'Quotation note',
            default => "Provider's note",
        };
    }
}
