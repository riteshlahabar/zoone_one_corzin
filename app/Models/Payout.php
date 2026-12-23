<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PayoutStatus;
use App\Models\Concerns\StoresRupees;
use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One settlement to one store for one period.
 *
 * status and the paid stamps are absent from $fillable: MarkPayoutPaidAction is
 * the only writer, and that is the point an admin claims money left the
 * marketplace. The totals are fillable because BuildSettlementAction computes
 * them from the lines in the transaction that creates them.
 */
#[Fillable([
    'seller_id', 'period_start', 'period_end',
    'orders_count', 'gross_paise', 'commission_paise', 'net_paise',
])]
class Payout extends Model
{
    use StoresRupees;

    /** Paise attributes and the DECIMAL rupee columns they are stored in. */
    protected const RUPEE_COLUMNS = [
        'gross_paise' => 'gross',
        'commission_paise' => 'commission',
        'net_paise' => 'net',
    ];

    /**
     * A settlement exists before anyone has sent the money. The column default
     * alone is not read back onto a created model, which would leave status
     * null until the row is refreshed.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending',
    ];

    protected function casts(): array
    {
        return [
            'status' => PayoutStatus::class,
            'period_start' => 'date',
            'period_end' => 'date',
            'orders_count' => 'integer',
            'gross' => 'decimal:2',
            'commission' => 'decimal:2',
            'net' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(PayoutLine::class);
    }

    public function paidBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }

    /** What the orders sold for, before commission. */
    public function gross(): Money
    {
        return Money::fromPaise((int) $this->gross_paise);
    }

    public function commission(): Money
    {
        return Money::fromPaise((int) $this->commission_paise);
    }

    /** What the store is actually paid: its share of the sales, less reduction(). */
    public function net(): Money
    {
        return Money::fromPaise((int) $this->net_paise);
    }

    /** The store's share of every sale inside: what the lines add up to. */
    public function share(): Money
    {
        return Money::fromDecimal($this->lines()->sum('net') ?? 0);
    }

    /** The part of share() the wallet no longer had when this was built. */
    public function reduction(): Money
    {
        return $this->share()->subtract($this->net());
    }

    /** "2 orders and 1 booking" — a settlement can hold both, and orders_count is every line. */
    public function contentsLabel(): string
    {
        $bookings = $this->lines()->whereNotNull('booking_id')->count();
        $orders = $this->orders_count - $bookings;

        return collect([
            $orders > 0 ? $orders.' '.str('order')->plural($orders) : null,
            $bookings > 0 ? $bookings.' '.str('booking')->plural($bookings) : null,
        ])->filter()->implode(' and ');
    }

    public function isPaid(): bool
    {
        return $this->status->isPaid();
    }

    #[Scope]
    protected function forSeller(Builder $query, int $sellerId): void
    {
        $query->where('seller_id', $sellerId);
    }

    /** The settlement run's queue: built, money not yet sent. */
    #[Scope]
    protected function pending(Builder $query): void
    {
        $query->where('status', PayoutStatus::Pending->value);
    }
}
