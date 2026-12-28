<?php

declare(strict_types=1);

namespace App\WhatsApp\Messages;

use Illuminate\Support\Str;

/**
 * Several names in one short value: "2 x Rice 1 kg, 1 x Oil and 3 more". It
 * stays under the length MessageText cuts a value at, so the "and 3 more" is
 * never lost.
 */
final class ShortList
{
    private const MAX_LENGTH = 150;

    private const NAME_LENGTH = 60;

    /** @param  iterable<string>  $names */
    public static function of(iterable $names): string
    {
        $names = collect($names)->map(fn (string $name): string => Str::limit(trim($name), self::NAME_LENGTH, '…'))
            ->filter()->values();
        $shown = '';

        foreach ($names as $i => $name) {
            $longer = $shown === '' ? $name : $shown.', '.$name;

            if (mb_strlen($longer) > self::MAX_LENGTH) {
                return $shown.' and '.($names->count() - $i).' more';
            }

            $shown = $longer;
        }

        return $shown;
    }
}
