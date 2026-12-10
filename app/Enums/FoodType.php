<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * The veg / non-veg mark on a food item. Offered only where the item's
 * super-category has uses_food_type switched on; everything else stays
 * NotApplicable and shows no mark.
 */
enum FoodType: string
{
    use HasOptions;

    case Veg = 'veg';
    case NonVeg = 'non_veg';
    case Egg = 'egg';
    case NotApplicable = 'na';

    public function label(): string
    {
        return match ($this) {
            self::Veg => 'Veg',
            self::NonVeg => 'Non-veg',
            self::Egg => 'Egg',
            self::NotApplicable => 'Not applicable',
        };
    }

    /** Whether the storefront draws the coloured dot for it. */
    public function hasMark(): bool
    {
        return $this !== self::NotApplicable;
    }

    /** The dot colour: green veg, brown-red non-veg, amber egg. */
    public function colour(): string
    {
        return match ($this) {
            self::Veg => '#0f8a3c',
            self::NonVeg => '#a52a1a',
            self::Egg => '#d99a00',
            self::NotApplicable => 'transparent',
        };
    }

    /**
     * A value or a label as typed in an import file ("Non-veg", "non_veg",
     * "Not applicable"), or null when it is none of them.
     */
    public static function fromInput(string $input): ?self
    {
        $key = trim(strtolower((string) preg_replace('/[^a-z]+/i', '_', trim($input))), '_');

        return match ($key) {
            'veg', 'vegetarian' => self::Veg,
            'non_veg', 'nonveg', 'non_vegetarian' => self::NonVeg,
            'egg', 'eggetarian' => self::Egg,
            'na', 'n_a', 'not_applicable' => self::NotApplicable,
            default => null,
        };
    }
}
