<?php

declare(strict_types=1);

namespace App\Actions\Lodging;

use App\Actions\Catalog\DeleteUnusedItemPhotosAction;
use App\Actions\Catalog\StoreItemPhotosAction;
use App\Actions\Lodging\Concerns\LocksTheLodge;
use App\Actions\Lodging\Data\RoomTypeData;
use App\Exceptions\LodgingRefusedException;
use App\Exceptions\PictureRefusedException;
use App\Models\LodgingRoomType;
use App\Pictures\SmallCopy;
use App\Repositories\Contracts\LodgingBookingRepositoryContract;
use App\Repositories\Contracts\LodgingRoomTypeRepositoryContract;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Adds or edits a room type of one lodge with its rooms and photos, all or
 * nothing. A room listed by id is renamed and keeps its bookings and walk-ins;
 * one no longer listed is removed. A new type is active.
 */
final class SaveRoomTypeAction
{
    use LocksTheLodge;

    public const MIN_PRICE_PAISE = 100;

    public const MAX_PRICE_PAISE = 99_999_999;

    public const MAX_GUESTS = 20;

    public const MAX_ROOMS = 100;

    public const MAX_PHOTOS = StoreItemPhotosAction::MAX;

    private const MAX_NAME = 60;

    public function __construct(
        private readonly LodgingRoomTypeRepositoryContract $types,
        private readonly LodgingBookingRepositoryContract $bookings,
        private readonly SyncRoomsAction $rooms,
        private readonly StoreItemPhotosAction $photos,
        private readonly DeleteUnusedItemPhotosAction $cleanup,
    ) {}

    /**
     * @param  ?int  $roomTypeId  null adds one
     *
     * @throws LodgingRefusedException on `room_type` (not this lodge's), `name`, `price`, `guests`, `photos`, `rooms` (none, too many,
     *                                 or one with a guest was left out) or `rooms.{index}` (that room's name is blank, too long or taken)
     * @throws PictureRefusedException a photo that cannot be used; its $upload is the file
     */
    public function handle(int $sellerId, RoomTypeData $data, ?int $roomTypeId = null): LodgingRoomType
    {
        $this->assertFilledIn($data);
        $current = $this->find($sellerId, $roomTypeId)->photos ?? [];
        // Before the lock: reducing photos is slow, and bookings would wait for it.
        $photos = $data->photos === null ? $current : $this->photos->handle($sellerId, null, $data->photos, $current);

        try {
            return DB::transaction(fn (): LodgingRoomType => $this->save($sellerId, $data, $roomTypeId, $photos));
        } catch (Throwable $e) {
            Storage::disk('public')->delete(SmallCopy::with(array_diff($photos, $current)));

            // Names the database holds to be the same, such as with and without an accent.
            throw $e instanceof UniqueConstraintViolationException
                ? new LodgingRefusedException('Two names are too alike. Give each room a different name.', 'rooms')
                : $e;
        }
    }

    /** @param  list<string>  $photos */
    private function save(int $sellerId, RoomTypeData $data, ?int $roomTypeId, array $photos): LodgingRoomType
    {
        $this->lockStore($sellerId);
        $type = $this->find($sellerId, $roomTypeId);
        $name = trim($data->name);
        $same = $this->types->findByName($name, $sellerId);

        if ($same !== null && (int) $same->id !== (int) $type->id) {
            throw new LodgingRefusedException("You already have a room type named \"{$same->name}\".", 'name');
        }

        $party = $type->exists ? $this->bookings->mostGuestsPerRoomOnType((int) $type->id) : 0;

        if ($data->maxGuests < $party) {
            throw new LodgingRefusedException("These rooms are booked for {$party} guests in one room. Keep at least {$party} until then.", 'guests');
        }

        $removed = array_diff($type->photos ?? [], $photos);
        $type->fill([
            'name' => $name,
            'price_per_night_paise' => $data->pricePerNightPaise,
            'max_guests' => $data->maxGuests,
            'photos' => $photos,
        ])->save();
        $this->rooms->handle($type, $data->rooms);
        DB::afterCommit(fn () => $this->cleanup->handle($removed, $sellerId));

        return $type;
    }

    private function find(int $sellerId, ?int $roomTypeId): LodgingRoomType
    {
        return $roomTypeId === null
            ? new LodgingRoomType(['seller_id' => $sellerId])
            : $this->types->findForSeller($roomTypeId, $sellerId) ?? throw new LodgingRefusedException('This room type no longer exists.', 'room_type');
    }

    private function assertFilledIn(RoomTypeData $data): void
    {
        $name = trim($data->name);

        [$field, $refusal] = match (true) {
            $name === '' => ['name', 'Enter the room type name.'],
            mb_strlen($name) > self::MAX_NAME => ['name', 'Keep the name to '.self::MAX_NAME.' characters.'],
            $data->pricePerNightPaise < self::MIN_PRICE_PAISE => ['price', 'Enter a price of at least ₹1 per night.'],
            $data->pricePerNightPaise > self::MAX_PRICE_PAISE => ['price', 'The price per night is too high.'],
            $data->maxGuests < 1 || $data->maxGuests > self::MAX_GUESTS => ['guests', 'Enter the number of guests, from 1 to '.self::MAX_GUESTS.'.'],
            count($data->photos ?? []) > self::MAX_PHOTOS => ['photos', 'A room type can have at most '.self::MAX_PHOTOS.' photos.'],
            $data->rooms === [] => ['rooms', 'Add at least one room.'],
            count($data->rooms) > self::MAX_ROOMS => ['rooms', 'A room type can have at most '.self::MAX_ROOMS.' rooms.'],
            default => [null, null],
        };

        if ($field !== null) {
            throw new LodgingRefusedException($refusal, $field);
        }
    }
}
