<?php

declare(strict_types=1);

namespace App\Actions\Lodging;

use App\Actions\Catalog\DeleteUnusedItemPhotosAction;
use App\Actions\Catalog\StoreItemPhotosAction;
use App\Actions\Lodging\Concerns\LocksTheLodge;
use App\Actions\Lodging\Data\RoomTypeData;
use App\Exceptions\LodgingRefusedException;
use App\Exceptions\PictureRefusedException;
use App\Lodging\Facility;
use App\Models\LodgingRoomType;
use App\Pictures\SmallCopy;
use App\Repositories\Contracts\LodgingBookingRepositoryContract;
use App\Repositories\Contracts\LodgingRoomTypeRepositoryContract;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Adds or edits a room type of one lodge with its facilities, its rooms and
 * their photos, all or nothing. A room listed by id is renamed and keeps its
 * bookings and walk-ins; one no longer listed is removed. A new type is active.
 * Photos the type itself has from before stay as they are.
 */
final class SaveRoomTypeAction
{
    use LocksTheLodge;

    public const MIN_PRICE_PAISE = 100;

    public const MAX_PRICE_PAISE = 99_999_999;

    public const MAX_GUESTS = 20;

    public const MAX_ROOMS = 100;

    /** Of one room. */
    public const MAX_PHOTOS = StoreItemPhotosAction::MAX;

    public const NO_PHOTO = 'Add at least one photo of this room.';

    private const MAX_NAME = 60;

    public function __construct(
        private readonly LodgingRoomTypeRepositoryContract $types,
        private readonly LodgingBookingRepositoryContract $bookings,
        private readonly SyncRoomsAction $rooms,
        private readonly StoreLodgingPhotosAction $photos,
        private readonly DeleteUnusedItemPhotosAction $cleanup,
    ) {}

    /**
     * @param  ?int  $roomTypeId  null adds one
     *
     * @throws LodgingRefusedException on `room_type` (not this lodge's), `name`, `price`, `guests`, `rooms` (none, too many, or one with a
     *                                 guest was left out), `rooms.{index}` (that room's name is blank, too long or taken),
     *                                 `rooms.{index}.photos` (none, or too many), `facilities` or `facilities.{index}`
     * @throws PictureRefusedException a photo that cannot be used; its $upload is the file
     */
    public function handle(int $sellerId, RoomTypeData $data, ?int $roomTypeId = null): LodgingRoomType
    {
        $this->assertFilledIn($data);
        $facilities = $data->facilities === null ? null : Facility::toStore($data->facilities);
        $type = $this->find($sellerId, $roomTypeId);
        $before = $this->types->photoPaths($type);
        // Before the lock: reducing photos is slow, and bookings would wait for it.
        $data = $this->photos->handle($type, $data);

        try {
            return DB::transaction(fn (): LodgingRoomType => $this->save($sellerId, $data, $facilities, $roomTypeId));
        } catch (Throwable $e) {
            Storage::disk('public')->delete(SmallCopy::with(array_diff($data->photoPaths(), $before)));

            // Names the database holds to be the same, such as with and without an accent.
            throw $e instanceof UniqueConstraintViolationException
                ? new LodgingRefusedException('Two names are too alike. Give each room a different name.', 'rooms')
                : $e;
        }
    }

    /**
     * @param  RoomTypeData  $data  its photos stored
     * @param  list<array{name: string, icon: string}>|null  $facilities
     */
    private function save(int $sellerId, RoomTypeData $data, ?array $facilities, ?int $roomTypeId): LodgingRoomType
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

        $before = $this->types->photoPaths($type);
        $type->fill([
            'name' => $name,
            'price_per_night_paise' => $data->pricePerNightPaise,
            'max_guests' => $data->maxGuests,
            'facilities' => $data->facilities === null ? $type->facilities : $facilities,
        ])->save();
        $this->rooms->handle($type, $data->rooms);
        $removed = array_diff($before, $this->types->photoPaths($type));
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
            $data->rooms === [] => ['rooms', 'Add at least one room.'],
            count($data->rooms) > self::MAX_ROOMS => ['rooms', 'A room type can have at most '.self::MAX_ROOMS.' rooms.'],
            default => [null, null],
        };

        if ($field !== null) {
            throw new LodgingRefusedException($refusal, $field);
        }

        foreach ($data->rooms as $i => $room) {
            $refusal = match (true) {
                $room->photos === [] => self::NO_PHOTO,
                count($room->photos ?? []) > self::MAX_PHOTOS => 'A room can have at most '.self::MAX_PHOTOS.' photos.',
                default => null,
            };

            if ($refusal !== null) {
                throw new LodgingRefusedException($refusal, "rooms.{$i}.photos");
            }
        }
    }
}
