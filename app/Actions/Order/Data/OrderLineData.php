<?php

declare(strict_types=1);

namespace App\Actions\Order\Data;

use App\Models\CommissionSlab;
use App\Models\Item;
use App\Support\GstSplit;
use App\Support\Money;
use InvalidArgumentException;

/**
 * The commission snapshot rule, in one place.
 *
 * Whoever builds an order line — checkout today, an admin manual order later —
 * goes through here, so the charged rate can only ever come from the slab that
 * was handed in and is copied onto the row beside the amount it produced.
 *
 * The slab's flat fee is charged per line, as CommissionSlab::commissionOn()
 * defines it.
 */
final readonly class OrderLineData
{
    public function __construct(
        public int $itemId,
        public string $itemName,
        public string $unitLabel,
        public ?string $sku,
        public Money $unitPrice,
        public int $quantity,
        public Money $lineTotal,
        public ?int $commissionSlabId,
        public int $commissionRateBps,
        public Money $commissionFlatFee,
        public Money $commission,
        public int $gstRateBps = 0,
        /** HSN/SAC as it stood at placement — printed on the GST invoice. */
        public ?string $hsnCode = null,
        /** This line's share of a seller-funded coupon discount. */
        public int $discountPaise = 0,
    ) {}

    /**
     * The same line carrying its share of a coupon discount. The discount is
     * the seller's, so commission is charged on what the customer actually
     * pays for the line, and GST (prices are inclusive) is taken out of that
     * same discounted amount — see gst().
     */
    public function withDiscount(int $discountPaise, CommissionSlab $slab): self
    {
        $discountPaise = max(0, min($discountPaise, $this->lineTotal->toPaise()));
        $net = $this->lineTotal->subtract(Money::fromPaise($discountPaise));

        return new self(
            itemId: $this->itemId,
            itemName: $this->itemName,
            unitLabel: $this->unitLabel,
            sku: $this->sku,
            unitPrice: $this->unitPrice,
            quantity: $this->quantity,
            lineTotal: $this->lineTotal,
            commissionSlabId: $this->commissionSlabId,
            commissionRateBps: $this->commissionRateBps,
            commissionFlatFee: $this->commissionFlatFee,
            commission: self::cap($slab->commissionOn(self::exGst($net, $this->gstRateBps)), $net),
            gstRateBps: $this->gstRateBps,
            hsnCode: $this->hsnCode,
            discountPaise: $discountPaise,
        );
    }

    /** What the customer pays for this line: line total less its discount share. */
    /**
     * Requirements 8.1–8.3: commission is taken on the discounted item price
     * without GST (prices are GST-inclusive) and without delivery.
     */
    private static function exGst(Money $inclusive, int $gstRateBps): Money
    {
        return Money::fromPaise(GstSplit::ofInclusive($inclusive->toPaise(), $gstRateBps)->taxablePaise);
    }

    public function net(): Money
    {
        return $this->lineTotal->subtract(Money::fromPaise($this->discountPaise));
    }

    public static function fromItem(Item $item, int $quantity, CommissionSlab $slab, int $gstRateBps = 0): self
    {
        if ($quantity < 1) {
            throw new InvalidArgumentException('An order line needs a quantity of at least 1.');
        }

        $lineTotal = $item->price()->multiply($quantity);

        return new self(
            itemId: (int) $item->id,
            itemName: $item->name,
            unitLabel: $item->unit_label,
            sku: $item->sku,
            unitPrice: $item->price(),
            quantity: $quantity,
            lineTotal: $lineTotal,
            commissionSlabId: $slab->exists ? (int) $slab->id : null,
            commissionRateBps: (int) $slab->rate_bps,
            commissionFlatFee: $slab->flatFee(),
            commission: self::cap($slab->commissionOn(self::exGst($lineTotal, $gstRateBps)), $lineTotal),
            gstRateBps: $gstRateBps,
            hsnCode: $item->hsnCode(),
        );
    }

    /**
     * The GST inside this GST-inclusive line, after its discount share: a
     * discount known at the time of supply and shown on the invoice reduces
     * the transaction value (CGST Act s.15(3)(a)), so taxable + GST equals
     * what the customer paid for the line.
     */
    public function gst(): GstSplit
    {
        return GstSplit::ofInclusive($this->net()->toPaise(), $this->gstRateBps);
    }

    /** What the seller keeps on this line. */
    public function netToSeller(): Money
    {
        return $this->net()->subtract($this->commission);
    }

    /** @return array<string, mixed> */
    public function toAttributes(): array
    {
        return [
            'item_id' => $this->itemId,
            'item_name' => $this->itemName,
            'unit_label' => $this->unitLabel,
            'sku' => $this->sku,
            'hsn_code' => $this->hsnCode,
            'unit_price_paise' => $this->unitPrice->toPaise(),
            'quantity' => $this->quantity,
            'line_total_paise' => $this->lineTotal->toPaise(),
            'commission_slab_id' => $this->commissionSlabId,
            'commission_rate_bps' => $this->commissionRateBps,
            'commission_flat_fee_paise' => $this->commissionFlatFee->toPaise(),
            'commission_paise' => $this->commission->toPaise(),
            'discount_paise' => $this->discountPaise,
            ...$this->gst()->toAttributes(),
        ];
    }

    /**
     * A flat fee cannot exceed the line it is charged on. Without this a small
     * line with a large flat fee produces a negative payout, which the unsigned
     * money columns cannot even hold.
     */
    private static function cap(Money $commission, Money $lineTotal): Money
    {
        return $commission->greaterThan($lineTotal) ? $lineTotal : $commission;
    }
}
