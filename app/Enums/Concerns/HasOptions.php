<?php

declare(strict_types=1);

namespace App\Enums\Concerns;

/**
 * Turns an enum into select-box options. Every enum using this must expose label().
 */
trait HasOptions
{
    /** @return array<string, string> value => label */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
