<?php

declare(strict_types=1);

namespace App\Support;

/**
 * The words a person reads for a stored column or import key: `business_type`
 * is "Business type", `price_rupees` is "Price (₹)", `ifsc` is "IFSC". Keys
 * stay what they are in code and in the database; only what is shown changes.
 */
final class FieldLabel
{
    /** Keys whose own words would not read well. */
    private const NAMED = [
        'parent_slug' => 'Marketplace category slug',
        'unit_label' => 'Selling unit',
        'compare_at_rupees' => 'Original price (₹)',
        'purchase_rupees' => 'Purchase price (₹)',
        'min_order' => 'Minimum order (₹)',
        'min_order_rupees' => 'Minimum order (₹)',
        'max_discount_rupees' => 'Maximum discount (₹)',
        'delivery_fee' => 'Delivery fee (₹)',
        'stock_qty' => 'Stock quantity',
        'variant_portion' => 'Variant/Portion',
        'max_per_order' => 'Maximum per order',
        'duration_min_minutes' => 'Shortest time (minutes)',
        'duration_max_minutes' => 'Longest time (minutes)',
        'duration_months' => 'Length (months)',
        'prep_minutes' => 'Preparation time (minutes)',
        'zone_radius_km' => 'Delivery radius (km)',
        'lat' => 'Latitude',
        'lng' => 'Longitude',
    ];

    private const ACRONYMS = ['cod', 'fssai', 'gst', 'gstin', 'hsn', 'id', 'ifsc', 'kyc', 'mrp', 'pan', 'sku', 'upi', 'url', 'utr'];

    public static function for(string $key): string
    {
        if (isset(self::NAMED[$key])) {
            return self::NAMED[$key];
        }

        // "is_active" is the yes/no column "Active".
        $words = explode('_', (string) preg_replace('/^is_/', '', $key));
        $unit = '';

        if (count($words) > 1 && in_array(end($words), ['rupees', 'paise'], true)) {
            array_pop($words);
            $unit = ' (₹)';
        }

        $words = array_map(fn (string $word): string => in_array($word, self::ACRONYMS, true) ? strtoupper($word) : $word, $words);

        return ucfirst(implode(' ', $words)).$unit;
    }

    /** "Default GST Rate" inside a sentence is "default GST rate"; "HSN", "ATMs" and "ZooneOne" stay. */
    public static function midSentence(string $label): string
    {
        return (string) preg_replace_callback('/\b[A-Z][a-z]+\b/', fn (array $word): string => lcfirst($word[0]), $label);
    }

    /**
     * @param  list<string>  $keys
     * @return array<string, string> key => label
     */
    public static function map(array $keys): array
    {
        return array_combine($keys, array_map(self::for(...), $keys));
    }
}
