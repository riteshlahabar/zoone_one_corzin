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
    ) {}

    /** @param  list<OrderLineData>  $lines */
    public static function fromLines(array $lines, Money $deliveryFee, bool $sellerKeepsFee): self
    {
        $itemsTotal = Money::zero();
        $commission = Money::zero();
        $gst = 0;

        foreach ($lines as $line) {
            $itemsTotal = $itemsTotal->add($line->lineTotal);
            $commission = $commission->add($line->commission);
            $gst += $line->gst()->gstPaise;
        }

        $payout = $itemsTotal->subtract($commission);

        return new self(
            itemsTotal: $itemsTotal,
            deliveryFee: $deliveryFee,
            grandTotal: $itemsTotal->add($deliveryFee),
            commissionTotal: $commission,
            sellerPayout: $sellerKeepsFee ? $payout->add($deliveryFee) : $payout,
            gstTotalPaise: $gst,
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
        ];
    }
}
