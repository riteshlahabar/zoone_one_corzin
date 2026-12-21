<?php

declare(strict_types=1);

namespace App\Support\SellingUnits;

/** "500 g" in a file taken apart: the quantity and the word after it. */
final class UnitText
{
    /** Other spellings => the short name they mean. */
    private const ALIASES = [
        'kgs' => 'kg', 'gm' => 'g', 'gms' => 'g', 'l' => 'litre', 'ltr' => 'litre', 'litres' => 'litre',
        'pc' => 'piece', 'pcs' => 'piece', 'pieces' => 'piece', 'pkt' => 'packet', 'packets' => 'packet',
        'boxes' => 'box', 'bottles' => 'bottle', 'plates' => 'plate', 'bowls' => 'bowl', 'glasses' => 'glass', 'cups' => 'cup',
    ];

    /** @return array{quantity: string, word: string}|null */
    public static function split(string $text): ?array
    {
        if (preg_match('/^(\d*(?:\.\d+)?)\s*(\pL.*)$/uD', trim($text), $parts) !== 1
            || ($quantity = UnitQuantity::parse($parts[1])) === null) {
            return null;
        }

        return ['quantity' => $quantity, 'word' => self::key($parts[2])];
    }

    /** Two spellings of one word are equal when their keys are. */
    public static function key(string $word): string
    {
        return mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $word)));
    }

    /** The short name a common spelling stands for. */
    public static function meant(string $key): string
    {
        return self::ALIASES[$key] ?? $key;
    }
}
