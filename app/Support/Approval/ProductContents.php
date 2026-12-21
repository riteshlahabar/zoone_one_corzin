<?php

declare(strict_types=1);

namespace App\Support\Approval;

use App\Models\Item;
use App\Models\ItemAttributeValue;
use App\Models\ItemImage;

/** What a product or variation holds beside its own columns, in one plain form, so two can be compared. */
final class ProductContents
{
    /** @return list<string> photo paths, cover first */
    public static function photos(Item $item): array
    {
        return collect([$item->image_path])
            ->merge(ItemImage::query()->where('item_id', $item->id)->orderBy('position')->orderBy('id')->pluck('path'))
            ->filter(fn ($path): bool => is_string($path) && $path !== '')
            ->unique()
            ->values()
            ->all();
    }

    /** @return array<int, int> a variation's attribute id => option id */
    public static function options(Item $variant): array
    {
        return self::sortedOptions(ItemAttributeValue::query()->where('item_id', $variant->id)
            ->whereNotNull('attribute_option_id')->pluck('attribute_option_id', 'attribute_id')->all());
    }

    /**
     * @param  array<int|string, mixed>  $options
     * @return array<int, int>
     */
    public static function sortedOptions(array $options): array
    {
        $options = array_map('intval', $options);
        ksort($options);

        return $options;
    }

    /**
     * Attribute values without blanks, choices in one order: a form that was
     * only opened and saved gives the same answer as the database.
     *
     * @param  array<int|string, mixed>  $values  attribute id => text, option id or option ids
     * @return array<int, string|list<string>>
     */
    public static function attributes(array $values): array
    {
        $plain = [];

        foreach ($values as $id => $value) {
            if (is_array($value)) {
                $value = array_values(array_unique(array_map('strval', array_filter($value, fn (mixed $v): bool => is_scalar($v) && $v !== ''))));
                sort($value);
            } else {
                $value = trim(str_replace(["\r\n", "\r"], "\n", (string) $value));
            }

            if ($value !== [] && $value !== '') {
                $plain[(int) $id] = $value;
            }
        }

        ksort($plain);

        return $plain;
    }
}
