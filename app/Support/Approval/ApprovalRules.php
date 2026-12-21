<?php

declare(strict_types=1);

namespace App\Support\Approval;

use App\Models\Item;
use App\Support\SpecificationText;
use BackedEnum;

/**
 * The one place that says which part of an approved product a seller may
 * change at once and which waits for ZooneOne (owner, 21-12-2026).
 *
 * At once: price, original price, stock, in stock, the most per order,
 * preparation time, and the seller's private cost price. Removing a
 * variation is at once too (DeleteItemVariantAction).
 *
 * Every other column waits, one added later included, until it is listed in
 * AT_ONCE. So do photos, attribute values, and a variation's options, SKU
 * and photos, and a new variation with its price.
 */
final class ApprovalRules
{
    public const AT_ONCE = [
        'price_paise', 'compare_at_price_paise', 'stock_qty', 'is_in_stock',
        'max_per_order', 'prep_minutes', 'purchase_price_paise',
    ];

    /** What one sale costs and how many there are. Belongs to the variations on a Variable product. */
    public const SELLING = ['price_paise', 'compare_at_price_paise', 'stock_qty', 'is_in_stock'];

    /**
     * The selling unit: the text customers read, and what it was made of. One
     * change, staged, shown and applied together under 'unit_label'.
     */
    public const UNIT = ['unit_label', 'unit_quantity', 'selling_unit_id'];

    /** Set by the system, never by an edit. */
    private const NOT_EDITED = ['seller_id', 'slug', 'kind', 'image_path'];

    /** What the admin and the seller read for each column that can wait. */
    public const LABELS = [
        'name' => 'Name',
        'category_id' => 'Subcategory',
        'short_description' => 'Short description',
        'description' => 'Description',
        'specifications' => 'Other specifications',
        'return_policy' => 'Return policy',
        'unit_label' => 'Selling unit',
        'product_type' => 'Product type',
        'food_type' => 'Food type',
        'sku' => 'SKU',
        'hsn_code' => 'HSN/SAC code',
        'gst_rate_id' => 'GST rate',
        'price_paise' => 'Selling price',
        'compare_at_price_paise' => 'Original price (MRP)',
        'stock_qty' => 'Stock',
        'is_in_stock' => 'In stock',
    ];

    /**
     * The changed columns of a validated save, split by the rule. Values that
     * equal the live ones are in neither list.
     *
     * @param  array<string, mixed>  $attributes  column => new value
     * @return array{now: array<string, mixed>, waits: array<string, mixed>}
     */
    public static function split(Item $live, array $attributes): array
    {
        $typeChanges = array_key_exists('product_type', $attributes)
            && self::differs('product_type', $live->product_type, $attributes['product_type']);
        $now = [];
        $waits = [];

        foreach ($attributes as $column => $value) {
            if (in_array($column, [...self::NOT_EDITED, ...self::UNIT], true)) {
                continue;
            }

            if (in_array($column, self::SELLING, true) && ($typeChanges || $live->isVariable())) {
                // Simple and Variable keep their price in different rows, so a
                // price entered with a change of type waits with that change.
                // A Variable product's own row has none to edit.
                if ($typeChanges) {
                    $waits[$column] = self::plain($column, $value);
                }

                continue;
            }

            if (self::differs($column, $live->getAttribute($column), $value)) {
                in_array($column, self::AT_ONCE, true)
                    ? $now[$column] = $value
                    : $waits[$column] = self::plain($column, $value);
            }
        }

        $unit = self::unitChange($live, $attributes);

        // The same text, now picked from the list: customers see no change.
        array_key_exists('unit_label', $unit) ? $waits += $unit : $now += $unit;

        return ['now' => $now, 'waits' => $waits];
    }

    /**
     * The selling unit when any part of it differs, as one: all three columns
     * for a new text, the two behind it when the text stays the same.
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private static function unitChange(Item $live, array $attributes): array
    {
        $unit = array_intersect_key($attributes, array_flip(self::UNIT));
        $changed = array_filter($unit, fn (mixed $value, string $column): bool => self::differs($column, $live->getAttribute($column), $value), ARRAY_FILTER_USE_BOTH);

        if ($changed === []) {
            return [];
        }

        if (! array_key_exists('unit_label', $changed)) {
            unset($unit['unit_label']);
        }

        return array_combine(array_keys($unit), array_map(self::plain(...), array_keys($unit), $unit));
    }

    /**
     * The columns of a stored proposal that may be applied: those the admin is
     * shown, with the unit whole. A text proposed before units came from a
     * list has nothing behind it, so it does not keep the live quantity.
     *
     * @param  array<string, mixed>  $fields
     * @return array<string, mixed>
     */
    public static function applicable(array $fields): array
    {
        $shown = array_intersect_key($fields, self::LABELS);

        return array_key_exists('unit_label', $shown) ? $shown + [
            'unit_quantity' => $fields['unit_quantity'] ?? null,
            'selling_unit_id' => $fields['selling_unit_id'] ?? null,
        ] : $shown;
    }

    public static function differs(string $column, mixed $was, mixed $now): bool
    {
        return self::comparable($column, $was) !== self::comparable($column, $now);
    }

    /** As stored in a proposal: only what JSON can hold. */
    public static function plain(string $column, mixed $value): mixed
    {
        return match (true) {
            $value instanceof BackedEnum => $value->value,
            is_string($value) => trim($value) === '' && $column !== 'unit_label' ? null : trim($value),
            default => $value,
        };
    }

    /** One text for every way of writing the same value: null and "", 5 and "5", old and new line ends. */
    private static function comparable(string $column, mixed $value): string
    {
        if ($column === 'specifications') {
            // Older label and value rows become text when the form opens them.
            $html = (string) (SpecificationText::fromInput(SpecificationText::forEditor(is_array($value) ? $value : null))['html'] ?? '');

            return trim((string) preg_replace(['/\s+/u', '/>\s+</u'], [' ', '><'], $html));
        }

        $value = self::plain($column, $value);

        return match (true) {
            $value === null => '',
            is_bool($value) => $value ? '1' : '0',
            default => trim(str_replace(["\r\n", "\r"], "\n", (string) $value)),
        };
    }
}
