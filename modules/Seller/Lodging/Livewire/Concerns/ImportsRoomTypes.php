<?php

declare(strict_types=1);

namespace Modules\Seller\Lodging\Livewire\Concerns;

use App\Actions\Lodging\Data\RoomData;
use App\Actions\Lodging\Data\RoomTypeData;
use App\Actions\Lodging\SaveRoomTypeAction;
use App\Livewire\Crud\Concerns\WithCrudImport;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\Import\ImportRefusal;
use App\Models\LodgingRoom;
use App\Models\LodgingRoomType;
use App\Repositories\Contracts\LodgingRoomRepositoryContract;
use App\Repositories\Contracts\LodgingRoomTypeRepositoryContract;
use Modules\Seller\Lodging\Livewire\RoomTypeRules;
use Throwable;

/**
 * The room types file: one row per type, its rooms in one cell with a comma
 * between them, as the export writes them. Photos are added on the form; the
 * ones a type has stay.
 */
trait ImportsRoomTypes
{
    use WithCrudImport;

    private function withImport(TableConfig $config): TableConfig
    {
        return $config
            ->importable(['room_type', 'price_per_night_rupees', 'guests', 'rooms'])
            ->importSample(
                ['room_type' => 'Standard AC Room', 'price_per_night_rupees' => '1500', 'guests' => '2', 'rooms' => '101, 102, 103'],
                ['room_type' => 'Family Room', 'price_per_night_rupees' => '3200', 'guests' => '5', 'rooms' => '201, Garden room'],
            )
            ->importNotes([
                'room_type' => 'A room type whose name already exists is updated.',
                'price_per_night_rupees' => 'For one room for one night.',
                'guests' => 'The most guests who can stay in one room.',
                'rooms' => 'The name or number of each room, with a comma and a space between them, such as 101, 102. For a room type you already have, a room not in the list is removed.',
            ]);
    }

    protected function importRules(): array
    {
        return RoomTypeRules::rules() + ['rooms' => ['required', 'string']];
    }

    protected function importMessages(): array
    {
        return RoomTypeRules::messages() + ['rooms.required' => 'Enter the room names or numbers, such as 101, 102.'];
    }

    protected function persistImportRows(array $rows): int
    {
        $save = app(SaveRoomTypeAction::class);
        $storeId = $this->storeId();

        foreach ($rows as $index => $row) {
            try {
                $name = trim((string) $row['room_type']);
                $existing = app(LodgingRoomTypeRepositoryContract::class)->findByName($name, $storeId);

                $save->handle($storeId, new RoomTypeData(
                    name: $name,
                    pricePerNightPaise: RoomTypeRules::pricePaise($row['price_per_night_rupees']),
                    maxGuests: (int) $row['guests'],
                    rooms: $this->importedRooms((string) $row['rooms'], $existing, $storeId),
                ), $existing?->id);
            } catch (Throwable $e) {
                throw ImportRefusal::atRow($index, $e);
            }
        }

        return count($rows);
    }

    /** @return list<RoomData> a name the type already has keeps that room, with its bookings */
    private function importedRooms(string $cell, ?LodgingRoomType $type, int $storeId): array
    {
        $own = $type === null ? [] : app(LodgingRoomRepositoryContract::class)->ofType((int) $type->id, $storeId)
            ->mapWithKeys(fn (LodgingRoom $room): array => ['='.mb_strtolower($room->name) => (int) $room->id])->all();
        $rooms = [];

        foreach (array_filter(array_map('trim', explode(',', $cell)), fn (string $name): bool => $name !== '') as $name) {
            $key = '='.mb_strtolower($name);
            $rooms[] = new RoomData($name, $own[$key] ?? null);
            // A name given twice is a second room, which the Action refuses.
            unset($own[$key]);
        }

        return $rooms;
    }
}
