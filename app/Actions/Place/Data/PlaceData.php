<?php

declare(strict_types=1);

namespace App\Actions\Place\Data;

use App\Support\Pincode;

/**
 * A nearby place as typed, from the admin form or an import row. Hours come
 * flat, as mon_opens, mon_closes and mon_closed … sun_closed.
 */
final readonly class PlaceData
{
    /** ISO weekday => key prefix. */
    public const DAYS = [1 => 'mon', 2 => 'tue', 3 => 'wed', 4 => 'thu', 5 => 'fri', 6 => 'sat', 7 => 'sun'];

    private const TEXTS = ['name', 'address_line', 'area', 'city', 'district', 'state'];

    private const OPTIONAL_TEXTS = ['short_description', 'about', 'price_range', 'phone', 'email', 'landmark'];

    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<array{weekday: int, opens_at: ?string, closes_at: ?string, is_closed: bool}>  $hours  empty when not known
     */
    private function __construct(public array $attributes, public array $hours) {}

    /** @param  array<string, mixed>  $input  already validated */
    public static function fromArray(array $input): self
    {
        $attributes = [
            'category_id' => (int) $input['category_id'],
            'subcategory_id' => ((int) ($input['subcategory_id'] ?? 0)) ?: null,
            'facilities' => self::tags((string) ($input['facilities'] ?? '')),
            'whatsapp' => self::blankToNull(preg_replace('/\D/', '', (string) ($input['whatsapp'] ?? ''))),
            'pincode' => Pincode::normalise((string) $input['pincode']),
            'lat' => round((float) $input['lat'], 7),
            'lng' => round((float) $input['lng'], 7),
            'is_active' => (bool) ($input['is_active'] ?? true),
        ];

        foreach (self::TEXTS as $key) {
            $attributes[$key] = trim((string) $input[$key]);
        }

        foreach (self::OPTIONAL_TEXTS as $key) {
            $attributes[$key] = self::blankToNull($input[$key] ?? null);
        }

        return new self($attributes, self::hours($input));
    }

    /** "Dine-in, Takeaway" → ['Dine-in', 'Takeaway'] @return list<string>|null */
    public static function tags(string $text): ?array
    {
        $tags = array_values(array_unique(array_filter(array_map(trim(...), explode(',', $text)), filled(...))));

        return $tags === [] ? null : $tags;
    }

    /** @return list<array{weekday: int, opens_at: ?string, closes_at: ?string, is_closed: bool}> */
    private static function hours(array $input): array
    {
        $days = [];

        foreach (self::DAYS as $weekday => $prefix) {
            $closed = (bool) ($input["{$prefix}_closed"] ?? false);
            $opens = $closed ? null : self::blankToNull($input["{$prefix}_opens"] ?? null);
            $closes = $closed ? null : self::blankToNull($input["{$prefix}_closes"] ?? null);

            if ($closed || ($opens !== null && $closes !== null)) {
                $days[] = [
                    'weekday' => $weekday,
                    'opens_at' => $opens === null ? null : $opens.':00',
                    // 23:59 means the end of the day, its last second included.
                    'closes_at' => $closes === null ? null : $closes.($closes === '23:59' ? ':59' : ':00'),
                    'is_closed' => $closed,
                ];
            }
        }

        return $days;
    }

    private static function blankToNull(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
