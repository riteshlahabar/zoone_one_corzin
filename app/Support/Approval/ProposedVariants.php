<?php

declare(strict_types=1);

namespace App\Support\Approval;

use App\Actions\Catalog\Data\VariantData;
use App\Actions\Catalog\SaveItemVariantAction;
use Illuminate\Support\Str;
use InvalidArgumentException;

/** The variations inside a waiting change: adding, finding and removing one, and no two alike. */
final class ProposedVariants
{
    public const MAX_NEW = 50;

    /** @param  array<string, mixed>  $entry  replaces the one with the same key, or is added */
    public static function put(ProposedChange $change, array $entry): ProposedChange
    {
        $list = $change->newVariants;
        $index = array_search($entry['key'], array_column($list, 'key'), true);
        $index === false ? $list[] = $entry : $list[$index] = $entry;

        return $change->with(['newVariants' => $list]);
    }

    public static function without(ProposedChange $change, string $key): ProposedChange
    {
        return $change->with(['newVariants' => array_values(array_filter(
            $change->newVariants, fn (array $entry): bool => $entry['key'] !== $key,
        ))]);
    }

    public static function freeKey(ProposedChange $change): string
    {
        do {
            $key = Str::lower(Str::random(10));
        } while ($change->newVariant($key) !== null);

        return $key;
    }

    public static function keyOfLabel(ProposedChange $change, string $label): ?string
    {
        foreach ($change->newVariants as $entry) {
            if (self::same($entry['label'], $label)) {
                return $entry['key'];
            }
        }

        return null;
    }

    /** The saved variations are checked by SaveItemVariantAction; this compares with the ones that wait. */
    public static function assertFree(ProposedChange $change, bool $variable, VariantData $data, string $label, ?int $exceptId = null, ?string $exceptKey = null): void
    {
        $others = [
            ...array_values(array_diff_key($change->variants, [(int) $exceptId => true])),
            ...array_filter($change->newVariants, fn (array $entry): bool => $entry['key'] !== $exceptKey),
        ];

        if ($data->sku !== null && self::same((string) ($change->fields['sku'] ?? ''), $data->sku)) {
            throw new InvalidArgumentException('Your waiting changes already give this SKU to the product.', SaveItemVariantAction::FIELD_SKU);
        }

        foreach ($others as $other) {
            if ($data->sku !== null && self::same((string) ($other['sku'] ?? ''), $data->sku)) {
                throw new InvalidArgumentException('Another variation waiting for approval already uses this SKU.', SaveItemVariantAction::FIELD_SKU);
            }

            $alike = $variable
                ? isset($other['options']) && ProductContents::sortedOptions($other['options']) === ProductContents::sortedOptions($data->options)
                : self::same((string) ($other['label'] ?? ''), $label);

            if ($alike) {
                throw new InvalidArgumentException('A variation like this is already waiting for approval.', $variable ? SaveItemVariantAction::FIELD_OPTIONS : 0);
            }
        }
    }

    private static function same(string $one, string $other): bool
    {
        return mb_strtolower(trim($one)) === mb_strtolower(trim($other));
    }
}
