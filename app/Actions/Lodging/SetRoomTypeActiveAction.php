<?php

declare(strict_types=1);

namespace App\Actions\Lodging;

use App\Actions\Lodging\Concerns\LocksTheLodge;
use App\Exceptions\LodgingRefusedException;
use App\Models\LodgingRoomType;
use App\Repositories\Contracts\LodgingRoomTypeRepositoryContract;
use Illuminate\Support\Facades\DB;

/**
 * Offers a room type to new bookings, or stops offering it. Bookings it has stay.
 */
final class SetRoomTypeActiveAction
{
    use LocksTheLodge;

    public function __construct(private readonly LodgingRoomTypeRepositoryContract $types) {}

    /** @throws LodgingRefusedException on `room_type` (not this lodge's) */
    public function handle(int $sellerId, int $roomTypeId, bool $active): LodgingRoomType
    {
        return DB::transaction(function () use ($sellerId, $roomTypeId, $active): LodgingRoomType {
            $this->lockStore($sellerId);
            $type = $this->types->findForSeller($roomTypeId, $sellerId)
                ?? throw new LodgingRefusedException('This room type no longer exists.', 'room_type');
            $type->update(['is_active' => $active]);

            return $type;
        });
    }
}
