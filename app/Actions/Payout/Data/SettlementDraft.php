<?php

declare(strict_types=1);

namespace App\Actions\Payout\Data;

use App\Models\Booking;
use App\Models\Order;
use App\Models\PayoutLine;
use App\Support\Money;
use Illuminate\Support\Collection;

/**
 * One settlement worked out and not written: its sales, what they earned the
 * store, and how much of that the store's wallet still has to pay out.
 *
 *   payable   = the smaller of share and what the wallet has available
 *   reduction = share − payable: already withdrawn, waiting to be paid, or
 *               used for commission the store owes
 */
final readonly class SettlementDraft
{
    /** @var list<array<string, int|null>> One payout line per sale. */
    public array $lines;

    /** @param  Collection<int, Order|Booking>  $sales */
    public function __construct(public Collection $sales, private Money $available)
    {
        $this->lines = $sales->map(fn (Order|Booking $sale): array => PayoutLine::attributesFrom($sale))->values()->all();
    }

    public function isEmpty(): bool
    {
        return $this->lines === [];
    }

    /** One money column of the lines, added up, in paise. */
    public function total(string $column): int
    {
        return (int) array_sum(array_column($this->lines, $column));
    }

    /** The store's share of these sales. */
    public function share(): Money
    {
        return Money::fromPaise($this->total('net_paise'));
    }

    public function payable(): Money
    {
        return $this->share()->greaterThan($this->available) ? $this->available : $this->share();
    }

    public function reduction(): Money
    {
        return $this->share()->subtract($this->payable());
    }
}
