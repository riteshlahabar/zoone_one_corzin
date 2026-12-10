<?php

declare(strict_types=1);

namespace App\Actions\Catalog\Data;

use App\Enums\FoodType;
use App\Support\Money;
use App\Support\TagList;

/**
 * The item extra fields, turned from validated input into column values.
 * Like ItemData's other optional fields, each is written only when the
 * caller sent its key — a screen or file without it leaves the stored value
 * alone.
 *
 *   hsn_code        "" → null; digits only
 *   purchase_rupees rupees → purchase_price_paise (integer paise); "" → null
 *   max_per_order   "" → null (no cap)
 *   food_type       value or label → FoodType; "" → not applicable
 *   tags            normalised by TagList; "" → null
 */
final class ItemExtras
{
    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public static function fromInput(array $input): array
    {
        $out = [];

        if (array_key_exists('hsn_code', $input)) {
            $hsn = preg_replace('/\D/', '', (string) $input['hsn_code']);
            $out['hsn_code'] = $hsn === '' ? null : $hsn;
        }

        if (array_key_exists('purchase_rupees', $input)) {
            $rupees = trim((string) $input['purchase_rupees']);
            $out['purchase_price_paise'] = $rupees === '' ? null : Money::fromRupees($rupees)->toPaise();
        }

        if (array_key_exists('max_per_order', $input)) {
            $cap = trim((string) $input['max_per_order']);
            $out['max_per_order'] = $cap === '' ? null : max(1, (int) $cap);
        }

        if (array_key_exists('food_type', $input)) {
            $type = $input['food_type'];
            $out['food_type'] = $type instanceof FoodType
                ? $type
                : (FoodType::fromInput((string) $type) ?? FoodType::NotApplicable);
        }

        if (array_key_exists('tags', $input)) {
            $out['tags'] = TagList::normalise((string) $input['tags']);
        }

        return $out;
    }
}
