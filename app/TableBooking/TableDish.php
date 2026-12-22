<?php

declare(strict_types=1);

namespace App\TableBooking;

use App\Models\Item;

/** One dish the customer ordered with a table, priced from the catalog now. */
final readonly class TableDish
{
    public function __construct(
        public Item $item,
        public int $quantity,
        public bool $fromCart,
    ) {}

    /** "Paneer Tikka · Half": the option's label tells a dish's options apart. */
    public static function nameOf(Item $item): string
    {
        $label = trim((string) $item->unit_label);

        return $label === '' ? (string) $item->name : $item->name.' · '.$label;
    }

    public function name(): string
    {
        return self::nameOf($this->item);
    }

    public function unitPricePaise(): int
    {
        return (int) $this->item->price_paise;
    }

    public function lineTotalPaise(): int
    {
        return $this->unitPricePaise() * $this->quantity;
    }
}
