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
    ) {}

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
            commissionSlabId: (int) $slab->id,
            commissionRateBps: (int) $slab->rate_bps,
            commissionFlatFee: $slab->flatFee(),
            commission: self::cap($slab->commissionOn($lineTotal), $lineTotal),
            gstRateBps: $gstRateBps,
            hsnCode: $item->hsnCode(),
        );
    }

    /** The GST inside this GST-inclusive line. */
    public function gst(): GstSplit
    {
        return GstSplit::ofInclusive($this->lineTotal->toPaise(), $this->gstRateBps);
    }

    /** What the seller keeps on this line. */
    public function netToSeller(): Money
    {
        return $this->lineTotal->subtract($this->commission);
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
