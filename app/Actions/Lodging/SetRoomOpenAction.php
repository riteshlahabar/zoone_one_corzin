<?php

declare(strict_types=1);

namespace App\Actions\Lodging;

use App\Actions\Lodging\Concerns\LocksTheLodge;
use App\Exceptions\LodgingRefusedException;
use App\Models\LodgingRoom;
use App\Repositories\Contracts\LodgingRoomRepositoryContract;
use Illuminate\Support\Facades\DB;

/**
 * Opens a room to new bookings, or closes it. Bookings and walk-ins it has stay.
 */
final class SetRoomOpenAction
{
    use LocksTheLodge;

    public function __construct(private readonly LodgingRoomRepositoryContract $rooms) {}

    /** @throws LodgingRefusedException on `room` (not this lodge's) */
    public function handle(int $sellerId, int $roomId, bool $open): LodgingRoom
    {
        return DB::transaction(function () use ($sellerId, $roomId, $open): LodgingRoom {
            $this->lockStore($sellerId);
            $room = $this->rooms->findForSeller($roomId, $sellerId)
                ?? throw new LodgingRefusedException('This room no longer exists.', 'room');
            $room->update(['is_open' => $open]);

            return $room;
        });
    }
}
