<?php

declare(strict_types=1);

namespace App\Actions\Trader\Data;

use App\Enums\SupplierType;
use App\Enums\TradeBuyer;
use App\Enums\TradeUnit;
use App\Trader\TraderDetailRules;
use App\WhatsApp\WhatsAppNumber;

/** A trader's checked details: the columns to write and the subcategories. */
final readonly class TraderDetailsData
{
    /**
     * @param  array<string, mixed>  $attributes  TraderDetail columns
     * @param  list<int>  $dealsIn  subcategory ids
     */
    private function __construct(public array $attributes, public array $dealsIn) {}

    /** @param  array<string, mixed>  $form  values TraderDetailRules accepted */
    public static function fromForm(array $form): self
    {
        $text = function (string $key) use ($form): ?string {
            $value = trim((string) ($form[$key] ?? ''));

            return $value === '' ? null : $value;
        };
        $quantity = $text('min_order_quantity');
        $attributes = [
            'supplier_type' => SupplierType::from((string) $form['supplier_type']),
            'market_name' => $text('market_name'),
            'years_in_business' => $text('years_in_business') === null ? null : (int) $text('years_in_business'),
            'min_order_quantity' => $quantity === null ? null : (int) $quantity,
            'min_order_unit' => $quantity === null ? null : TradeUnit::from((string) $form['min_order_unit']),
            'supplies_to' => array_values(array_filter(TradeBuyer::cases(),
                fn (TradeBuyer $buyer): bool => in_array($buyer->value, (array) ($form['supplies_to'] ?? []), true))),
        ];

        foreach (array_keys(TraderDetailRules::BUYING) as $key) {
            $attributes[$key] = $text($key);
        }

        return new self(
            // Only a store's: a place has its own WhatsApp column.
            [...$attributes, 'whatsapp' => WhatsAppNumber::tenDigits($text('trader_whatsapp'))],
            array_values(array_unique(array_map(intval(...), (array) ($form['deals_in'] ?? [])))),
        );
    }
}
