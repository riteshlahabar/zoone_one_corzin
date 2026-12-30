<?php

declare(strict_types=1);

namespace App\Trader;

use App\Enums\SupplierType;
use App\Enums\TradeBuyer;
use App\Enums\TradeUnit;

/**
 * What a trader's details may hold, one message per field and rule. Shared by
 * the seller's form and the admin's place form, whose keys are `form.<field>`.
 */
final class TraderDetailRules
{
    /** The buying information: key => label. */
    public const BUYING = [
        'price_validity' => 'Price validity',
        'payment_terms' => 'Payment terms',
        'pickup_delivery' => 'Pickup / delivery',
        'packaging' => 'Packaging',
        'quality' => 'Quality / grade',
    ];

    private const TEXT = 150;

    private const MARKET = 120;

    private const MAX_YEARS = 150;

    private const MAX_QUANTITY = 9_999_999;

    /**
     * @param  list<int>  $subcategoryIds  the ones the trader may deal in
     * @return array<string, list<mixed>>
     */
    public static function rules(array $subcategoryIds): array
    {
        return [
            'form.supplier_type' => ['required', 'in:'.implode(',', array_keys(SupplierType::options()))],
            'form.deals_in' => ['array'],
            'form.deals_in.*' => ['integer', 'in:'.implode(',', $subcategoryIds)],
            'form.market_name' => ['nullable', 'string', 'max:'.self::MARKET],
            'form.years_in_business' => ['nullable', 'integer', 'between:1,'.self::MAX_YEARS],
            'form.min_order_quantity' => ['nullable', 'integer', 'between:1,'.self::MAX_QUANTITY],
            'form.min_order_unit' => ['exclude_without:form.min_order_quantity', 'required', 'in:'.implode(',', array_keys(TradeUnit::options()))],
            'form.supplies_to' => ['array'],
            'form.supplies_to.*' => ['in:'.implode(',', array_keys(TradeBuyer::options()))],
            ...array_fill_keys(array_map(fn (string $key): string => 'form.'.$key, array_keys(self::BUYING)), ['nullable', 'string', 'max:'.self::TEXT]),
        ];
    }

    /** @return array<string, string> */
    public static function messages(): array
    {
        $years = 'Enter whole years from 1 to '.self::MAX_YEARS.'.';
        $quantity = 'Enter a whole number, such as 500.';
        $messages = [
            'form.supplier_type.required' => 'Choose the supplier type.',
            'form.supplier_type.in' => 'Choose Wholesaler, Farmer / Producer or Distributor.',
            'form.deals_in.*.integer' => 'Choose the subcategories from the list.',
            'form.deals_in.*.in' => 'Choose the subcategories from the list.',
            'form.market_name.max' => 'Keep the market name to '.self::MARKET.' characters.',
            'form.years_in_business.integer' => $years,
            'form.years_in_business.between' => $years,
            'form.min_order_quantity.integer' => $quantity,
            'form.min_order_quantity.between' => $quantity,
            'form.min_order_unit.required' => 'Choose kg or quintal.',
            'form.min_order_unit.in' => 'Choose kg or quintal.',
            'form.supplies_to.*.in' => 'Choose the buyers from the list.',
        ];

        foreach (self::BUYING as $key => $label) {
            $messages["form.{$key}.max"] = "Keep {$label} to ".self::TEXT.' characters.';
        }

        return $messages;
    }
}
