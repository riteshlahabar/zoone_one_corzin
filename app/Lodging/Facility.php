<?php

declare(strict_types=1);

namespace App\Lodging;

use App\Enums\FacilityIcon;
use App\Exceptions\LodgingRefusedException;

/**
 * One facility of a room type or of a whole lodge: a name and an icon. The two
 * lists are apart: `lodging_room_types.facilities` and `sellers.facilities`,
 * each a list of {name, icon}, null when there is none.
 */
final readonly class Facility
{
    /** As many, and as long, as the facilities of a nearby place. */
    public const MAX = 12;

    public const NAME_LENGTH = 40;

    private function __construct(
        public string $name,
        public FacilityIcon $icon,
    ) {}

    /**
     * A stored list to show, in its order. A row that cannot be read is left out.
     *
     * @param  array<mixed>|null  $stored
     * @return list<self>
     */
    public static function listOf(?array $stored): array
    {
        $facilities = [];

        foreach ($stored ?? [] as $row) {
            $name = is_array($row) ? trim((string) ($row['name'] ?? '')) : '';

            if ($name !== '') {
                $facilities[] = new self($name, FacilityIcon::tryFrom((string) ($row['icon'] ?? '')) ?? FacilityIcon::Tick);
            }
        }

        return $facilities;
    }

    /**
     * The list to store for what the seller typed.
     *
     * @param  list<array{name: string, icon: string}>  $typed
     * @return list<array{name: string, icon: string}>|null
     *
     * @throws LodgingRefusedException on `facilities` (too many) or `facilities.{index}` (its name or icon)
     */
    public static function toStore(array $typed): ?array
    {
        if (count($typed) > self::MAX) {
            throw new LodgingRefusedException('List at most '.self::MAX.' facilities.', 'facilities');
        }

        $rows = [];

        foreach ($typed as $i => $row) {
            $name = trim($row['name']);

            $refusal = match (true) {
                $name === '' => 'Enter the facility name.',
                mb_strlen($name) > self::NAME_LENGTH => 'Keep each facility to '.self::NAME_LENGTH.' characters.',
                isset($rows[mb_strtolower($name)]) => "\"{$name}\" is listed twice.",
                FacilityIcon::tryFrom($row['icon']) === null => 'Choose an icon from the list.',
                default => null,
            };

            if ($refusal !== null) {
                throw new LodgingRefusedException($refusal, "facilities.{$i}");
            }

            $rows[mb_strtolower($name)] = ['name' => $name, 'icon' => $row['icon']];
        }

        return $rows === [] ? null : array_values($rows);
    }
}
