<?php

declare(strict_types=1);

namespace Modules\Admin\Place\Livewire\Concerns;

use App\Enums\BusinessType;
use App\Models\Place;
use App\Pictures\PictureStore;
use App\Repositories\Contracts\CatalogRepositoryContract;
use App\Repositories\Contracts\PlaceRepositoryContract;
use Illuminate\Http\UploadedFile;
use Livewire\Attributes\Locked;
use Modules\Admin\Place\Parts\PlacePart;
use Modules\Admin\Place\Parts\PlaceParts;

/**
 * The part of the place form that belongs to the chosen category's business
 * type (PlaceParts). What was typed, or saved earlier, is kept when another
 * category is chosen and is back when the first one is.
 */
trait HoldsPlaceParts
{
    private const ROW_PHOTOS = 'form.*.*.photo';

    /** @var list<string> the business types whose part is in the form already */
    #[Locked]
    public array $heldParts = [];

    /** @var array<string, string> "<list>.<row key>" => URL of the saved photo */
    #[Locked]
    public array $savedRowPhotos = [];

    /** @var array<string, list<int>> list => ids of saved rows to delete on save */
    #[Locked]
    public array $removedRows = [];

    #[Locked]
    public int $rowCounter = 0;

    public function addPartRow(string $list): void
    {
        $part = $this->placePart();
        $rows = $this->form[$list] ?? [];

        if ($part === null || ! isset($part->lists()[$list]) || count($rows) >= $part->lists()[$list]['max']) {
            return;
        }

        $key = 'n'.(++$this->rowCounter);
        $this->form[$list][$key] = $part->blankRow($list);
        $this->resetValidation('form.'.$list);
        $this->dispatch('crud-focus-invalid', field: "{$list}.{$key}.row");
    }

    public function removePartRow(string $list, string $key): void
    {
        $part = $this->placePart();

        if ($part === null || ! isset($part->lists()[$list], $this->form[$list][$key])) {
            return;
        }

        $id = (int) ($this->form[$list][$key]['id'] ?? 0);

        if ($id > 0) {
            $this->removedRows[$list][] = $id;
        }

        $this->forgetFailedUpload("form.{$list}.{$key}.photo");
        unset($this->form[$list][$key], $this->savedRowPhotos["{$list}.{$key}"]);
        $this->resetValidation();
    }

    public function partNoun(string $list): string
    {
        return $this->placePart()?->lists()[$list]['noun'] ?? 'row';
    }

    public function partIsFull(string $list): bool
    {
        return count((array) ($this->form[$list] ?? [])) >= ($this->placePart()?->lists()[$list]['max'] ?? 0);
    }

    private function placePart(): ?PlacePart
    {
        return PlaceParts::for($this->chosenBusinessType());
    }

    /** The facilities text box is then hidden, and what it held stays as it was saved. */
    private function partListsFacilities(): bool
    {
        return PlaceParts::listsFacilities($this->chosenBusinessType());
    }

    private function chosenBusinessType(): ?BusinessType
    {
        $id = $this->chosenCategoryId();

        return $id === null ? null : app(CatalogRepositoryContract::class)->findCategory($id)?->businessType();
    }

    /** Brings the part of the chosen category into the form, once. */
    private function holdPart(): void
    {
        $type = $this->chosenBusinessType();
        $part = PlaceParts::for($type);

        if ($part === null || in_array($type->value, $this->heldParts, true)) {
            return;
        }

        $place = $this->placeId === null ? null : app(PlaceRepositoryContract::class)->find($this->placeId);
        $values = $place === null ? $part->blank() : $part->load($place);

        foreach (array_keys($part->lists()) as $list) {
            $values[$list] = $this->rowsOf($list, $values[$list] ?? []);
        }

        $this->form = [...$this->form, ...$values];
        $this->heldParts[] = $type->value;
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return array<string, array<string, mixed>>
     */
    private function rowsOf(string $list, array $rows): array
    {
        $held = [];

        foreach ($rows as $row) {
            $key = 'n'.(++$this->rowCounter);

            if (filled($row['photo_url'] ?? null)) {
                $this->savedRowPhotos["{$list}.{$key}"] = (string) $row['photo_url'];
            }

            unset($row['photo_url']);
            $held[$key] = $row;
        }

        return $held;
    }

    private function savePart(Place $place): void
    {
        $this->placePart()?->save($place, $this->partForm(), $this->removedRows);
    }

    /** @return array<string, mixed> what a part is given: the form, and the place it is of */
    private function partForm(): array
    {
        return [...$this->form, 'place_id' => $this->placeId];
    }

    /** @return array<string, mixed>|null crud.image-field state of a row's photo; null for any other field */
    private function rowPhotoState(string $key): ?array
    {
        if (! str_ends_with($key, '.photo')) {
            return null;
        }

        $row = substr($key, 0, -strlen('.photo'));

        return [
            'model' => 'form.'.$key, 'saved' => $this->savedRowPhotos[$row] ?? null,
            'removeFlag' => "form.{$row}.remove_photo", 'shape' => 'width:96px;height:72px',
        ];
    }

    /** @return array<string, int> */
    private function rowPhotoLimits(): array
    {
        return [self::ROW_PHOTOS => PictureStore::MAX_KILOBYTES];
    }

    /** Error bag key of the row this photo was chosen in; null when it is not a row's. */
    private function rowHolding(?UploadedFile $file): ?string
    {
        foreach (array_keys($this->placePart()?->lists() ?? []) as $list) {
            foreach ((array) ($this->form[$list] ?? []) as $key => $row) {
                if ($file !== null && ($row['photo'] ?? null) === $file) {
                    return "form.{$list}.{$key}.photo";
                }
            }
        }

        return null;
    }
}
