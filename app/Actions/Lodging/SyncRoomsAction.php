<?php

declare(strict_types=1);

namespace App\Actions\Lodging;

use App\Actions\Lodging\Data\RoomData;
use App\Exceptions\LodgingRefusedException;
use App\Models\LodgingRoom;
use App\Models\LodgingRoomType;
use App\Repositories\Contracts\LodgingRoomRepositoryContract;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Makes a room type's rooms the list the seller gave: renames, adds and
 * removes, each with its photos. Called by SaveRoomTypeAction, under its lock
 * on the store.
 */
final class SyncRoomsAction
{
    private const MAX_NAME = 40;

    public function __construct(private readonly LodgingRoomRepositoryContract $rooms) {}

    /**
     * @param  list<RoomData>  $wanted  with their photos stored (StoreLodgingPhotosAction)
     *
     * @throws LodgingRefusedException on `rooms` or `rooms.{index}`
     */
    public function handle(LodgingRoomType $type, array $wanted): void
    {
        $sellerId = (int) $type->seller_id;
        $current = $this->rooms->ofType((int) $type->id, $sellerId)->keyBy('id');
        $others = $this->rooms->allForSeller($sellerId)->whereNotIn('id', $current->keys());

        $this->assertStillThere($wanted, $current);
        $names = $this->names($wanted, $others);
        $this->remove($type, $current->except(array_map(fn (RoomData $room): ?int => $room->id, $wanted)));

        $renamed = collect($wanted)->filter(fn (RoomData $room, int $i): bool => $room->id !== null && $current[$room->id]->name !== $names[$i]);
        // Two rooms may swap names, and a name is unique in the lodge at every step.
        $renamed->each(fn (RoomData $room) => $current[$room->id]->update(['name' => Str::random(self::MAX_NAME)]));
        $renamed->each(fn (RoomData $room, int $i) => $current[$room->id]->update(['name' => $names[$i]]));

        foreach ($wanted as $i => $room) {
            $photos = $room->photos === null ? [] : ['photos' => $room->photos ?: null];

            if ($room->id === null) {
                $type->rooms()->create(['seller_id' => $sellerId, 'name' => $names[$i], ...$photos]);
            } else {
                $current[$room->id]->update($photos);
            }
        }
    }

    /**
     * @param  list<RoomData>  $wanted
     * @param  Collection<int, LodgingRoom>  $current  by id
     */
    private function assertStillThere(array $wanted, Collection $current): void
    {
        $seen = [];

        foreach ($wanted as $i => $room) {
            if ($room->id !== null && (! $current->has($room->id) || in_array($room->id, $seen, true))) {
                throw new LodgingRefusedException('This room no longer exists. Reload the page and try again.', "rooms.{$i}");
            }

            $seen[] = $room->id;
        }
    }

    /**
     * @param  list<RoomData>  $wanted
     * @param  Collection<int, LodgingRoom>  $others  the lodge's rooms of other types
     * @return list<string> as they are saved, in the order given
     */
    private function names(array $wanted, Collection $others): array
    {
        $taken = $others->map(fn (LodgingRoom $room): string => mb_strtolower($room->name))->all();
        $names = [];

        foreach ($wanted as $i => $room) {
            $name = trim($room->name);
            $refusal = match (true) {
                $name === '' => 'Enter the room name or number.',
                mb_strlen($name) > self::MAX_NAME => 'Keep the room name to '.self::MAX_NAME.' characters.',
                in_array(mb_strtolower($name), $taken, true) => "You already have a room named \"{$name}\".",
                default => null,
            };

            if ($refusal !== null) {
                throw new LodgingRefusedException($refusal, "rooms.{$i}");
            }

            $taken[] = mb_strtolower($name);
            $names[] = $name;
        }

        return $names;
    }

    /** @param  Collection<int, LodgingRoom>  $removed  by id */
    private function remove(LodgingRoomType $type, Collection $removed): void
    {
        if ($removed->isEmpty()) {
            return;
        }

        $inUse = $this->rooms->inUseOfType((int) $type->id, (int) $type->seller_id)
            ->first(fn (LodgingRoom $room): bool => $removed->has($room->id));

        if ($inUse !== null) {
            throw new LodgingRefusedException("{$inUse->title()} has a booking or walk-in, so it cannot be removed. Close it instead.", 'rooms');
        }

        $removed->each(fn (LodgingRoom $room): ?bool => $room->delete());
    }
}
