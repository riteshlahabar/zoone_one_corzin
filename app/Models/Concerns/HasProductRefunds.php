<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Enums\OrderStatus;
use App\Enums\RefundRequestStatus;
use App\Support\Money;
use App\Support\Refund\RefundQuote;

/**
 * Refunds work product by product: an order with some products refunded stays
 * Delivered, and everything it earned is then read net of them. The order's
 * own totals stay as they were sold; only an approved refund request is
 * subtracted. App\Repositories\NetOfRefunds is the same rule in SQL.
 */
trait HasProductRefunds
{
    /** The approved refund on this order, product by product. Null when there is none. */
    public function refundGiven(): ?RefundQuote
    {
        $request = $this->refundRequest;

        return $request?->status === RefundRequestStatus::Approved ? RefundQuote::for($this, $request) : null;
    }

    /** The same, only while the rest of the order stands. */
    public function partRefund(): ?RefundQuote
    {
        return $this->status === OrderStatus::Delivered ? $this->refundGiven() : null;
    }

    /** Money the customer got back through a refund request. */
    public function refundedAmount(): Money
    {
        $request = $this->refundRequest;

        return $request?->status === RefundRequestStatus::Approved ? ($request->approvedAmount() ?? Money::zero()) : Money::zero();
    }

    /** Goods after the store's coupon, less refunded products. */
    public function netSale(): Money
    {
        return $this->itemsTotal()->subtract($this->discount())->subtract($this->partRefund()?->amount ?? Money::zero());
    }

    public function netCommission(): Money
    {
        return $this->commissionTotal()->subtract($this->partRefund()?->commission ?? Money::zero());
    }

    public function netPayout(): Money
    {
        return $this->sellerPayout()->subtract($this->partRefund()?->storeShare ?? Money::zero());
    }
}
