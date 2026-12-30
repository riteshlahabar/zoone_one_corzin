<?php

declare(strict_types=1);

namespace Modules\Admin\Place\Parts;

use App\Enums\BusinessType;

/** Which business types have a part of their own in the place form. */
final class PlaceParts
{
    /** @var array<string, class-string<PlacePart>> */
    private const PARTS = [
        BusinessType::MarketYard->value => TraderPart::class,
    ];

    public static function for(?BusinessType $type): ?PlacePart
    {
        $part = self::PARTS[$type?->value] ?? null;

        return $part === null ? null : app($part);
    }
}
