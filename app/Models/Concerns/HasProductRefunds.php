<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Enums\CommissionStage;
use App\Enums\OrderStatus;
use App\Enums\RefundRequestStatus;
use App\Models\RefundRequest;
use App\Support\Money;
use App\Support\Refund\RefundableProducts;
use App\Support\Refund\RefundQuote;
use Illuminate\Support\Collection;

/**
 * Refunds work product by product: an order with some products refunded stays
 * Delivered, and everything it earned is then read net of them. The order's
 * own totals stay as they were sold; only approved refund requests, one or
 * several, are subtracted. App\Repositories\NetOfRefunds is the same rule in SQL.
 */
trait HasProductRefunds
{
    /** @return Collection<int, RefundRequest> oldest first */
    public function approvedRefunds(): Collection
    {
        return $this->refundRequests
            ->filter(fn (RefundRequest $request): bool => $request->status === RefundRequestStatus::Approved)
            ->sortBy('id')->values();
    }

    /**
     * What approved requests have given back so far.
     *
     * @param  RefundRequest|null  $before  count only the requests before this one
     * @return array<int, int> order line id => quantity
     */
    public function refundedQuantities(?RefundRequest $before = null): array
    {
        $quantities = [];

        foreach ($this->approvedRefunds() as $request) {
            if ($before !== null && $request->id >= $before->id) {
                continue;
            }

            foreach (RefundableProducts::quantitiesIn($request, $this) as $lineId => $qty) {
                $quantities[$lineId] = ($quantities[$lineId] ?? 0) + $qty;
            }
        }

        return $quantities;
    }

    /** Everything refunded on this order, product by product. Null when nothing was. */
    public function refundGiven(): ?RefundQuote
    {
        $quantities = $this->refundedQuantities();

        return $quantities === [] ? null : RefundQuote::forQuantities($this, $quantities);
    }

    /** The same, only while the rest of the order stands. */
    public function partRefund(): ?RefundQuote
    {
        return $this->status === OrderStatus::Delivered ? $this->refundGiven() : null;
    }

    /** Money the customer got back through refund requests. */
    public function refundedAmount(): Money
    {
        return Money::fromPaise((int) $this->approvedRefunds()->sum('approved_paise'));
    }

    /** Goods after the store's coupon, less refunded products. */
    public function netSale(): Money
    {
        return $this->itemsTotal()->subtract($this->discount())->subtract($this->partRefund()?->amount ?? Money::zero());
    }

    /** Rejected, cancelled or refunded whole: the store keeps nothing of it, as in its wallet. */
    public function endedWithoutEarning(): bool
    {
        return $this->status->commissionStage() === CommissionStage::NotEarned;
    }

    public function netCommission(): Money
    {
        if ($this->endedWithoutEarning()) {
            return Money::zero();
        }

        return $this->commissionTotal()->subtract($this->partRefund()?->commission ?? Money::zero());
    }

    public function netPayout(): Money
    {
        if ($this->endedWithoutEarning()) {
            return Money::zero();
        }

        return $this->sellerPayout()->subtract($this->partRefund()?->storeShare ?? Money::zero());
    }
}
