<?php

declare(strict_types=1);

namespace Modules\Seller\Lodging\Livewire\Concerns;

use App\Models\LodgingRoom;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;

/**
 * Photos of its own for each room of the room type form, on the rows of
 * NamesRooms: at least one, the first is the room's cover. The files are
 * checked and held by HandlesItemPhotos; a row keeps only its own tokens.
 * Nothing is stored until the form is saved.
 *
 * Rows are known by key: a file still uploading for a row that is gone is
 * dropped.
 */
trait PhotographsRooms
{
    /** @var array<string, array<int, mixed>> row key => its file input; emptied into the row */
    public array $roomPhotos = [];

    /** @var array<string, list<string>> row key => its photo tokens, the cover first */
    #[Locked]
    public array $roomPhotoOrder = [];

    public function updatedRoomPhotos(mixed $files, ?string $key = null): void
    {
        $this->roomPhotos = [];

        if ($key !== null && isset($this->roomNames[$key])) {
            $this->roomPhotoOrder[$key] = $this->takePhotos(
                is_array($files) ? $files : [$files], $this->roomPhotoOrder[$key] ?? [], 'roomPhotos.'.$key,
            );
        }
    }

    public function removeRoomPhoto(string $key, string $token): void
    {
        if ($this->rowHolds($key, $token)) {
            $this->roomPhotoOrder[$key] = array_values(array_diff($this->roomPhotoOrder[$key], [$token]));
            $this->forgetPhoto($token);
        }
    }

    public function moveRoomPhoto(string $key, string $token, int $by): void
    {
        if ($this->rowHolds($key, $token)) {
            $this->roomPhotoOrder[$key] = $this->orderMoving($this->roomPhotoOrder[$key], $token, $by);
        }
    }

    public function makeRoomCover(string $key, string $token): void
    {
        if ($this->rowHolds($key, $token)) {
            $this->roomPhotoOrder[$key] = [$token, ...array_values(array_diff($this->roomPhotoOrder[$key], [$token]))];
        }
    }

    /** @return list<array{token: string, url: ?string, name: string}> for the view */
    public function roomPhotoTiles(string $key): array
    {
        return $this->tilesFor($this->roomPhotoOrder[$key] ?? []);
    }

    private function loadRoomPhotos(string $key, LodgingRoom $room): void
    {
        foreach ($room->photos ?? [] as $index => $path) {
            $token = 'r'.$room->id.'-'.$index;
            $this->storedPhotos[$token] = $path;
            $this->roomPhotoOrder[$key][] = $token;
        }
    }

    /** The photos of a row being removed go with it. */
    private function forgetRoomPhotos(string $key): void
    {
        foreach ($this->roomPhotoOrder[$key] ?? [] as $token) {
            $this->forgetPhoto($token);
        }

        $this->forgetFailedUpload('roomPhotos.'.$key);
        unset($this->roomPhotoOrder[$key], $this->roomPhotos[$key]);
    }

    /** @return list<string> the tokens of every row */
    private function roomPhotoTokens(): array
    {
        return array_merge([], ...array_values($this->roomPhotoOrder));
    }

    /** @return list<mixed> the file input is emptied into the row, so it is the row's own photos that count */
    private function roomPhotoRule(string $key): array
    {
        return [Rule::requiredIf(($this->roomPhotoOrder[$key] ?? []) === [])];
    }

    private function rowHolds(string $key, string $token): bool
    {
        return in_array($token, $this->roomPhotoOrder[$key] ?? [], true);
    }
}
