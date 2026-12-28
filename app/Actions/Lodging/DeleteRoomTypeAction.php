<?php

declare(strict_types=1);

namespace App\Actions\Lodging;

use App\Actions\Catalog\DeleteUnusedItemPhotosAction;
use App\Actions\Lodging\Concerns\LocksTheLodge;
use App\Exceptions\DeleteBlockedException;
use App\Exceptions\LodgingRefusedException;
use App\Repositories\Contracts\LodgingBookingRepositoryContract;
use App\Repositories\Contracts\LodgingRoomTypeRepositoryContract;
use App\Repositories\Contracts\LodgingWalkInRepositoryContract;
use Illuminate\Support\Facades\DB;

/**
 * Deletes a room type that never had a booking and has no walk-in now or to
 * come, with its rooms and the photos of both.
 */
final class DeleteRoomTypeAction
{
    use LocksTheLodge;

    public function __construct(
        private readonly LodgingRoomTypeRepositoryContract $types,
        private readonly LodgingBookingRepositoryContract $bookings,
        private readonly LodgingWalkInRepositoryContract $walkIns,
        private readonly DeleteUnusedItemPhotosAction $photos,
    ) {}

    /**
     * @throws DeleteBlockedException it has a booking or a walk-in; the message says to switch it off instead
     * @throws LodgingRefusedException on `room_type` (not this lodge's)
     */
    public function handle(int $sellerId, int $roomTypeId): void
    {
        DB::transaction(function () use ($sellerId, $roomTypeId): void {
            // The same lock a new booking takes, so none can slip in here.
            $this->lockStore($sellerId);
            $type = $this->types->findForSeller($roomTypeId, $sellerId)
                ?? throw new LodgingRefusedException('This room type no longer exists.', 'room_type');
            $bookings = $this->bookings->countOnType($roomTypeId);
            $walkIns = $this->walkIns->upcomingCountOnType($roomTypeId);
            $inUse = array_filter([
                str('booking')->plural($bookings)->value() => $bookings,
                str('walk-in')->plural($walkIns)->value() => $walkIns,
            ]);

            if ($inUse !== []) {
                throw DeleteBlockedException::because('room type', $inUse, 'Switch it off instead.');
            }

            $photos = $this->types->photoPaths($type);
            $type->delete();
            DB::afterCommit(fn () => $this->photos->handle($photos, $sellerId));
        });
    }
}
