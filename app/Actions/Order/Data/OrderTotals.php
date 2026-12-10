<?php

declare(strict_types=1);

namespace App\Actions\Order\Data;

use App\Support\Money;

/**
 * The five money columns on an order, derived from the line snapshots.
 *
 * Here rather than inside PlaceOrderAction because this is the payout rule,
 * and a payout rule written inside the one caller that needs it today is a
 * rule the settlement run will quietly re-derive differently tomorrow:
 *
 *   items    = sum of the line totals
 *   grand    = items + delivery fee        — what the customer pays
 *   payout   = items − commission + fee    — what the seller is owed
 *
 * Commission is charged on the goods only. The delivery fee is the seller's
 * when the seller delivers (v1 always), so it passes through untaxed; on a
 * pickup order it is zero and the question does not arise.
 */
final readonly class OrderTotals
{
    public function __construct(
        public Money $itemsTotal,
        public Money $deliveryFee,
        public Money $grandTotal,
        public Money $commissionTotal,
        public Money $sellerPayout,
        public int $gstTotalPaise = 0,
        public int $discountPaise = 0,
    ) {}

    /**
     * A seller-funded coupon discount is the sum of the lines' shares:
     * grand = items − discount + fee, payout = items − discount − commission
     * (+ fee). Commission on each line was already taken on the discounted
     * amount, so grand − payout is still exactly the commission.
     *
     * @param  list<OrderLineData>  $lines
     */
    public static function fromLines(array $lines, Money $deliveryFee, bool $sellerKeepsFee): self
    {
        $itemsTotal = Money::zero();
        $commission = Money::zero();
        $gst = 0;
        $discount = 0;

        foreach ($lines as $line) {
            $itemsTotal = $itemsTotal->add($line->lineTotal);
            $commission = $commission->add($line->commission);
            $gst += $line->gst()->gstPaise;
            $discount += $line->discountPaise;
        }

        $paid = $itemsTotal->subtract(Money::fromPaise($discount));
        $payout = $paid->subtract($commission);

        return new self(
            itemsTotal: $itemsTotal,
            deliveryFee: $deliveryFee,
            grandTotal: $paid->add($deliveryFee),
            commissionTotal: $commission,
            sellerPayout: $sellerKeepsFee ? $payout->add($deliveryFee) : $payout,
            gstTotalPaise: $gst,
            discountPaise: $discount,
        );
    }

    /** @return array<string, int> */
    public function toAttributes(): array
    {
        return [
            'items_total_paise' => $this->itemsTotal->toPaise(),
            'delivery_fee_paise' => $this->deliveryFee->toPaise(),
            'grand_total_paise' => $this->grandTotal->toPaise(),
            'commission_total_paise' => $this->commissionTotal->toPaise(),
            'seller_payout_paise' => $this->sellerPayout->toPaise(),
            'gst_total_paise' => $this->gstTotalPaise,
            'discount_paise' => $this->discountPaise,
        ];
    }
}
