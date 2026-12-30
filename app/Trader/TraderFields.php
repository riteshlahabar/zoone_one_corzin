<?php

declare(strict_types=1);

namespace App\Trader;

use App\Enums\ProduceGrade;
use App\Enums\SupplierType;
use App\Enums\TradeBuyer;
use App\Enums\TradeStock;
use App\Enums\TradeUnit;
use App\Livewire\Crud\Config\Field;
use App\Models\TraderDetail;
use App\Models\TraderProduct;
use App\Support\Money;

/**
 * The fields of a trader's details and of one product, the same in the seller
 * panel and in the admin's place form, with the values a saved one fills in.
 */
final class TraderFields
{
    /**
     * @param  array<int, string>  $subcategories
     * @return list<Field>
     */
    public static function details(array $subcategories, bool $withWhatsApp): array
    {
        return [
            Field::select('supplier_type', 'Supplier type', SupplierType::options())->required()->width(4)->placeholder('Choose the supplier type'),
            Field::multiSelect('deals_in', 'Deals in', $subcategories)->width(8)->searchable('subcategory')
                ->placeholder($subcategories === [] ? 'No subcategories yet' : 'Choose the subcategories')->disabled($subcategories === []),
            Field::text('market_name', 'Market name')->width(6)->placeholder('Pune Market Yard'),
            Field::number('years_in_business', 'Years in business')->width(6)->placeholder('8'),
            Field::number('min_order_quantity', 'Minimum order quantity')->width(3)->placeholder('500'),
            Field::select('min_order_unit', 'Unit', TradeUnit::options())->width(3)->placeholder('kg or quintal'),
            ...($withWhatsApp ? [Field::text('trader_whatsapp', 'WhatsApp number')->width(6)->placeholder('9876543210')] : []),
            Field::multiSelect('supplies_to', $withWhatsApp ? 'Who you supply' : 'Who they supply', TradeBuyer::options())->width(6)
                ->searchable('buyer')->placeholder('Choose the buyers'),
        ];
    }

    /** @return list<Field> */
    public static function buying(): array
    {
        $examples = [
            'price_validity' => 'Confirm the current rate before ordering',
            'payment_terms' => 'Discuss directly with the supplier',
            'pickup_delivery' => 'Confirm availability and charges',
            'packaging' => 'Confirm bag or crate options',
            'quality' => 'Confirm the sample and grade',
        ];

        return array_map(fn (string $key): Field => Field::text($key, TraderDetailRules::BUYING[$key])->width(6)->placeholder($examples[$key]),
            array_keys(TraderDetailRules::BUYING));
    }

    /**
     * @param  string  $path  put before each key, such as "products.n1."
     * @return list<Field> without the photo, which each screen uploads its own way
     */
    public static function product(string $path, bool $asksForPrice): array
    {
        return [
            Field::text($path.'name', 'Product name')->required()->width(4)->placeholder('Red Onion'),
            Field::text($path.'size_variety', 'Size or variety')->width(4)->placeholder('Medium size'),
            Field::select($path.'grade', 'Grade', ProduceGrade::options())->required()->width(4)->placeholder('Choose the grade'),
            Field::checkbox($path.'ask_price', TradePrice::ASK)->width(3)->live(),
            ...($asksForPrice ? [] : [
                Field::money($path.'price_from', 'Price from')->required()->width(3),
                Field::money($path.'price_to', 'Price to')->width(3),
                Field::select($path.'price_unit', 'Price unit', TradeUnit::options())->required()->width(3)->placeholder('kg or quintal'),
            ]),
            Field::select($path.'stock', 'Stock', TradeStock::options())->required()->width(4)->placeholder('Choose the stock'),
            Field::checkbox($path.'is_active', 'Active')->width(4),
        ];
    }

    /** @return array<string, mixed> */
    public static function detailValues(?TraderDetail $detail): array
    {
        $values = [
            'supplier_type' => (string) $detail?->supplier_type?->value,
            'deals_in' => array_map(strval(...), $detail?->dealsIn->modelKeys() ?? []),
            'market_name' => (string) $detail?->market_name,
            'years_in_business' => (string) $detail?->years_in_business,
            'min_order_quantity' => (string) $detail?->min_order_quantity,
            'min_order_unit' => (string) $detail?->min_order_unit?->value,
            'trader_whatsapp' => (string) $detail?->whatsapp,
            'supplies_to' => $detail?->supplies_to?->map(fn (TradeBuyer $buyer): string => $buyer->value)->values()->all() ?? [],
        ];

        foreach (array_keys(TraderDetailRules::BUYING) as $key) {
            $values[$key] = (string) $detail?->{$key};
        }

        return $values;
    }

    /** @return array<string, mixed> of one product; a new one is active */
    public static function productValues(?TraderProduct $product): array
    {
        $rupees = fn (?int $paise): string => $paise === null ? '' : Money::fromPaise($paise)->toRupees();

        return [
            'name' => (string) $product?->name,
            'size_variety' => (string) $product?->size_variety,
            'grade' => (string) $product?->grade?->value,
            'ask_price' => $product !== null && $product->asksForPrice(),
            'price_from' => $rupees($product?->price_from_paise),
            'price_to' => $rupees($product?->price_to_paise),
            'price_unit' => (string) $product?->price_unit?->value,
            'stock' => (string) $product?->stock?->value,
            'is_active' => $product === null || $product->is_active,
        ];
    }

    /**
     * The subcategories a trader may choose, with the ones it has that the
     * admin switched off or moved since: they stay until the trader removes them.
     *
     * @param  array<int, string>  $active
     * @return array<int, string>
     */
    public static function subcategories(array $active, ?TraderDetail $detail): array
    {
        foreach ($detail?->dealsIn ?? [] as $category) {
            $active += [(int) $category->id => $category->name.' (switched off)'];
        }

        return $active;
    }
}
