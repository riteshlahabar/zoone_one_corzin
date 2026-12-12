<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Support\Money;

/**
 * Money columns hold DECIMAL(12,2) rupees (point 18, decision #42). The
 * application's arithmetic stays exact in integer paise through Money, so
 * each model maps its paise attribute names onto its rupee columns here:
 * reading converts "499.50" to 49950, writing 49950 stores "499.50". This is
 * the only place the two units meet; queries use the rupee column names.
 *
 * A model using this declares: protected const RUPEE_COLUMNS = ['price_paise' => 'price', ...];
 */
trait StoresRupees
{
    public function getAttribute($key)
    {
        $column = static::RUPEE_COLUMNS[$key] ?? null;

        if ($column === null) {
            return parent::getAttribute($key);
        }

        $rupees = parent::getAttribute($column);

        return $rupees === null ? null : Money::fromDecimal($rupees)->toPaise();
    }

    public function setAttribute($key, $value)
    {
        $column = static::RUPEE_COLUMNS[$key] ?? null;

        if ($column === null) {
            return parent::setAttribute($key, $value);
        }

        return parent::setAttribute($column, $value === null ? null : Money::fromPaise((int) $value)->toDecimal());
    }

    /** The rupee column behind a paise attribute, for sorting and queries. */
    public static function rupeeColumn(string $attribute): ?string
    {
        return static::RUPEE_COLUMNS[$attribute] ?? null;
    }
}
