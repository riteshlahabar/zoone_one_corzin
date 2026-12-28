<?php

declare(strict_types=1);

namespace Modules\Customer\Lodging\Livewire\Concerns;

use App\Lodging\FreeRoomType;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;

/**
 * The rooms picked from the available ones, all of one room type. With one room
 * asked for the press that books it picks it; with more they are picked one by
 * one. The ids are in the address bar, so a refresh and signing in keep them.
 * They are only what the browser says: RoomPicker decides what can be booked.
 */
trait PicksRooms
{
    /** Room ids, with a comma between them. */
    #[Url]
    public string $picked = '';

    /** Picking a room of another type starts again with that type. */
    public function pick(string $roomId): void
    {
        $this->resetValidation();
        $free = $this->freeRooms();
        $found = $free === null ? null : $this->typeWith([(int) $roomId], $free);

        if ($free !== null && $found === null) {
            $this->addError('roomType', 'That room is not available for these dates any more. Please pick another room.');
        }

        if ($found === null) {
            $this->focusFirstError();

            return;
        }

        $kept = $this->pickedOf($found);

        if (count($kept) >= $found->rooms && ! in_array((int) $roomId, $kept, true)) {
            $this->addError('picked.'.$found->type->id, "You have picked {$found->rooms} of {$found->rooms} rooms. Take one off to pick another.");
            $this->focusFirstError();

            return;
        }

        $this->picked = implode(',', array_unique([...$kept, (int) $roomId]));
    }

    public function unpick(string $roomId): void
    {
        $this->resetValidation();
        $this->picked = implode(',', array_diff($this->pickedIds(), [(int) $roomId]));
    }

    /** @return list<int> */
    private function pickedIds(): array
    {
        return array_values(array_unique(array_map(intval(...), array_filter(explode(',', $this->picked), ctype_digit(...)))));
    }

    /**
     * After the dates, the guests or the number of rooms have changed, or a room has gone.
     *
     * @param  Collection<int, FreeRoomType>  $free
     */
    private function dropPicksThatDoNotFit(Collection $free): void
    {
        $found = $this->typeWith($this->pickedIds(), $free);

        // Nothing is marked as picked when one press books the room.
        $this->picked = $found === null || $found->rooms === 1 ? '' : implode(',', array_slice($this->pickedOf($found), 0, $found->rooms));
    }

    /**
     * @param  list<int>  $roomIds
     * @param  Collection<int, FreeRoomType>  $free
     */
    private function typeWith(array $roomIds, Collection $free): ?FreeRoomType
    {
        return $free->first(fn (FreeRoomType $found): bool => $found->available->whereIn('id', $roomIds)->isNotEmpty());
    }

    /** @return list<int> the picks that are available rooms of this type */
    private function pickedOf(FreeRoomType $found): array
    {
        return array_values(array_intersect($this->pickedIds(), $found->available->pluck('id')->all()));
    }
}
