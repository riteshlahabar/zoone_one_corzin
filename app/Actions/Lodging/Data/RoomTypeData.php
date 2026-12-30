<?php

declare(strict_types=1);

namespace App\Actions\Lodging\Data;

/** What the lodge filled in for one room type. */
final readonly class RoomTypeData
{
    /**
     * @param  list<RoomData>  $rooms  all its rooms: one it has now that is not listed here is removed
     * @param  list<array{name: string, icon: string}>|null  $facilities  in the order shown; null leaves them as they are (an import)
     */
    public function __construct(
        public string $name,
        public int $pricePerNightPaise,
        public int $maxGuests,
        public array $rooms,
        public ?array $facilities = null,
    ) {}

    /** @return list<string> every stored path its rooms name */
    public function photoPaths(): array
    {
        $photos = array_merge([], ...array_map(fn (RoomData $room): array => $room->photos ?? [], $this->rooms));

        return array_values(array_filter($photos, is_string(...)));
    }
}
