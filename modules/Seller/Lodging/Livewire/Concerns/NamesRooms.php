<?php

declare(strict_types=1);

namespace Modules\Seller\Lodging\Livewire\Concerns;

use App\Actions\Lodging\Data\RoomData;
use App\Actions\Lodging\SaveRoomTypeAction;
use App\Models\LodgingRoom;
use Livewire\Attributes\Locked;
use Modules\Seller\Lodging\Livewire\RoomTypeRules;

/**
 * The rooms of the room type form: one box for each room's name or number,
 * added and removed one by one. Rows are known by key, not by place, so
 * removing one never moves what was typed in another. Which row is a room the
 * lodge already has sits in a #[Locked] map the browser cannot change. The
 * photos of each row are PhotographsRooms'.
 */
trait NamesRooms
{
    /** @var array<string, mixed> row key => the name typed */
    public array $roomNames = [];

    /** @var array<string, int> row key => id of the saved room */
    #[Locked]
    public array $roomIds = [];

    /** @var array<int, string> id of each saved room => its name in small letters */
    #[Locked]
    public array $savedRooms = [];

    #[Locked]
    public int $roomCounter = 0;

    /** @param  iterable<LodgingRoom>  $rooms */
    private function loadRooms(iterable $rooms): void
    {
        foreach ($rooms as $room) {
            $key = $this->newRoomRow($room->name);
            $this->roomIds[$key] = (int) $room->id;
            $this->loadRoomPhotos($key, $room);
            $this->savedRooms[(int) $room->id] = mb_strtolower($room->name);
        }

        if ($this->roomNames === []) {
            $this->newRoomRow();
        }
    }

    public function addRoom(): void
    {
        if (count($this->roomNames) < SaveRoomTypeAction::MAX_ROOMS) {
            $this->dispatch('lodging-room-added', field: 'room-'.$this->newRoomRow());
        }
    }

    public function removeRoom(string $key): void
    {
        if (count($this->roomNames) > 1) {
            $this->forgetRoomPhotos($key);
            unset($this->roomNames[$key], $this->roomIds[$key]);
            $this->resetValidation(['roomNames.'.$key, 'form.rooms']);
        }
    }

    private function newRoomRow(string $name = ''): string
    {
        $key = 'r'.(++$this->roomCounter);
        $this->roomNames[$key] = $name;

        return $key;
    }

    /** @return array<string, list<mixed>> room by room, so the first message is the first on screen */
    private function roomRules(): array
    {
        $rules = [];

        foreach (array_keys($this->roomNames) as $key) {
            $rules['roomNames.'.$key] = ['bail', 'required', 'string', 'max:'.RoomTypeRules::ROOM_LENGTH];
            $rules['roomPhotos.'.$key] = $this->roomPhotoRule($key);
        }

        // Joined to each name above; only a rule with a * compares the rooms.
        return [...$rules, 'roomNames.*' => ['distinct:ignore_case']];
    }

    /** @return array<string, string> */
    private function roomMessages(): array
    {
        return [
            'roomNames.*.required' => 'Enter the name or number, or remove this room.',
            'roomNames.*.string' => 'Enter the name or number, such as 101.',
            'roomNames.*.max' => 'Keep it to '.RoomTypeRules::ROOM_LENGTH.' characters or fewer.',
            'roomNames.*.distinct' => 'This name is used twice. Give each room its own.',
            'roomPhotos.*.required' => SaveRoomTypeAction::NO_PHOTO,
        ];
    }

    /** @return list<RoomData> in the order on screen, which is what a refusal's rooms.{index} counts in */
    private function typedRooms(): array
    {
        $rooms = [];
        // A room taken off and typed in again is the same room, with its bookings.
        $removed = array_flip(array_diff_key($this->savedRooms, array_flip($this->roomIds)));

        foreach ($this->roomNames as $key => $typed) {
            $name = trim((string) $typed);
            $rooms[] = new RoomData($name, $this->roomIds[$key] ?? $removed[mb_strtolower($name)] ?? null, $this->orderedPhotos($this->roomPhotoOrder[$key] ?? []));
        }

        return $rooms;
    }

    /** The error key of the row a refusal's rooms.{index} means, or rooms.{index}.photos. */
    private function roomRowAt(string $field): string
    {
        $key = array_keys($this->roomNames)[(int) substr($field, strlen('rooms.'))] ?? null;

        return $key === null ? 'form.rooms' : (str_ends_with($field, '.photos') ? 'roomPhotos.' : 'roomNames.').$key;
    }
}
