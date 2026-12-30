<?php

declare(strict_types=1);

namespace App\Pump;

use BackedEnum;
use Closure;

/**
 * Reads what a form or an import file says about a petrol pump. A form sends
 * the stored value and a file has the words the export writes, so both are read.
 */
final class PumpInput
{
    /** @var array<string, string> what the availability box offers */
    public const AVAILABILITY = ['1' => 'Available', '0' => 'Not available'];

    /** The most EV chargers one pump may have. */
    public const MAX_CHARGERS = 50;

    /**
     * @template T of BackedEnum
     *
     * @param  class-string<T>  $enum  one with options()
     * @return T|null
     */
    public static function pick(string $enum, mixed $typed): ?BackedEnum
    {
        $value = self::keyOf($enum::options(), $typed);

        return $value === null ? null : $enum::from($value);
    }

    public static function available(mixed $typed): ?bool
    {
        $key = is_bool($typed) ? (string) (int) $typed : self::keyOf(self::AVAILABILITY, $typed);

        return $key === null ? null : $key === '1';
    }

    /** @param  class-string<BackedEnum>  $enum */
    public static function oneOf(string $enum): Closure
    {
        return self::isIn($enum::options());
    }

    public static function saysAvailable(): Closure
    {
        return self::isIn(self::AVAILABILITY);
    }

    /**
     * The stored values whose words contain what was searched for.
     *
     * @param  array<int|string, string>  $options
     * @return list<string>
     */
    public static function matching(array $options, string $term): array
    {
        return array_map('strval', array_keys(array_filter($options, fn (string $label): bool => mb_stripos($label, $term) !== false)));
    }

    /** @param  array<int|string, string>  $options */
    private static function isIn(array $options): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($options): void {
            if (self::keyOf($options, $value) === null) {
                $fail('Choose one of: '.implode(', ', $options).'.');
            }
        };
    }

    /** @param  array<int|string, string>  $options */
    private static function keyOf(array $options, mixed $typed): ?string
    {
        if (! is_scalar($typed)) {
            return null;
        }

        $typed = mb_strtolower(trim((string) $typed));

        foreach ($options as $key => $label) {
            if ($typed === (string) $key || $typed === mb_strtolower($label)) {
                return (string) $key;
            }
        }

        return null;
    }
}
