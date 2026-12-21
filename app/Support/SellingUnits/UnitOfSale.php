<?php

declare(strict_types=1);

namespace App\Support\SellingUnits;

use App\Models\Item;
use App\Models\SellingUnit;

/** The three item columns that say what one sale is. They are only ever written together. */
final readonly class UnitOfSale
{
    private function __construct(
        public string $label,
        public ?string $quantity = null,
        public ?int $unitId = null,
    ) {}

    /**
     * The quantity and unit the item already has keep its text as it is:
     * "1 KG" is not rewritten as "1 kg", nor after admin renames the unit.
     *
     * @param  list<Item>  $known  the item with its waiting change, then as customers see it
     */
    public static function of(string $quantity, SellingUnit $unit, array $known = []): self
    {
        foreach ($known as $item) {
            if ((int) $item->selling_unit_id === (int) $unit->id && $item->unit_quantity === $quantity && (string) $item->unit_label !== '') {
                return self::keptFrom($item);
            }
        }

        return new self($quantity.' '.$unit->short_name, $quantity, (int) $unit->id);
    }

    /** Older free text, or '' for a product whose variations carry their own. */
    public static function text(string $label): self
    {
        return new self($label);
    }

    public static function keptFrom(Item $item): self
    {
        return new self(
            (string) $item->unit_label,
            $item->unit_quantity,
            $item->selling_unit_id === null ? null : (int) $item->selling_unit_id,
        );
    }

    /** @return array{unit_label: string, unit_quantity: ?string, selling_unit_id: ?int} for ItemData::fromArray() */
    public function toInput(): array
    {
        return ['unit_label' => $this->label, 'unit_quantity' => $this->quantity, 'selling_unit_id' => $this->unitId];
    }
}
