<?php

declare(strict_types=1);

namespace Modules\Admin\Place\Livewire;

use App\Actions\Place\Data\PlaceData;
use App\Actions\Place\SavePlaceAction;
use App\Livewire\Concerns\SavesPicturesWithRecord;
use App\Livewire\Crud\Config\FormConfig;
use App\Livewire\Crud\ResourceForm;
use App\Models\Place;
use App\Repositories\Contracts\PincodeRepositoryContract;
use App\Repositories\Contracts\PlaceRepositoryContract;
use Illuminate\Http\UploadedFile;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Modules\Admin\Place\Livewire\Concerns\ChoosesPlaceCategory;
use Modules\Admin\Place\Livewire\Concerns\HandlesPlacePhotos;
use Modules\Admin\Place\Livewire\Concerns\HoldsPlaceParts;
use RuntimeException;

/**
 * Add or edit one nearby place. SavePlaceAction owns the write; what only one
 * business type has (HoldsPlaceParts) is saved with it, all or nothing.
 */
#[Layout('cuba.layouts.master')]
final class PlaceForm extends ResourceForm
{
    use ChoosesPlaceCategory;
    use HandlesPlacePhotos {
        fieldHolding as private photoFieldHolding;
        imageFieldState as private mainPhotoState;
        uploadLimits as private photoLimits;
    }
    use HoldsPlaceParts;
    use SavesPicturesWithRecord;

    #[Locked]
    public ?int $placeId = null;

    public function mount(?int $id = null): void
    {
        $this->form = [...$this->blankForm(), 'image' => null, 'is_active' => true];

        if ($id === null) {
            return;
        }

        $place = app(PlaceRepositoryContract::class)->find($id) ?? abort(404);
        $this->placeId = (int) $place->id;
        $this->loadPhotos($place);
        $this->loadCategory($place);
        $this->form = [...$this->form, ...$this->valuesOf($place)];
        $this->holdPart();
    }

    /** A known pincode fills in the district and state; the admin can still change them. */
    public function updatedForm(mixed $value, string $key): void
    {
        if ($key === 'category_id') {
            $this->categoryChanged();
            $this->holdPart();
        }

        if ($key !== 'pincode') {
            return;
        }

        $row = app(PincodeRepositoryContract::class)->centroid((string) $value);

        if ($row !== null) {
            $this->form['district'] = $row->city;
            $this->form['state'] = $row->state;
            $this->resetValidation(['form.pincode', 'form.district', 'form.state']);
        }
    }

    /** @return array{pins: list<array<string, mixed>>, centre: ?array{lat: float, lng: float}} for the map field */
    public function mapState(): array
    {
        $lat = $this->form['lat'] ?? '';
        $lng = $this->form['lng'] ?? '';
        $placed = is_numeric($lat) && is_numeric($lng) && abs((float) $lat) <= 90 && abs((float) $lng) <= 180;
        $centre = $placed ? null : app(PincodeRepositoryContract::class)->located((string) ($this->form['pincode'] ?? ''));

        return [
            'pins' => $placed ? [['lat' => (float) $lat, 'lng' => (float) $lng, 'title' => (string) ($this->form['name'] ?? '')]] : [],
            'centre' => $centre === null ? null : ['lat' => (float) $centre->lat, 'lng' => (float) $centre->lng],
        ];
    }

    protected function formConfig(): FormConfig
    {
        return PlaceFormFields::config($this->placeId !== null, $this->categoryOptions(), $this->subcategoryOptions(), $this->chosenCategoryId() !== null,
            $this->placePart()?->sections($this->partForm()) ?? [], ! $this->partListsFacilities());
    }

    /** @return array<string, mixed> crud.image-field state: the main photo, or a row's in a part */
    public function imageFieldState(string $key): array
    {
        return $this->rowPhotoState($key) ?? $this->mainPhotoState($key);
    }

    protected function uploadLimits(): array
    {
        return [...$this->photoLimits(), ...$this->rowPhotoLimits()];
    }

    protected function fieldHolding(?UploadedFile $file): string
    {
        return $this->rowHolding($file) ?? $this->photoFieldHolding($file);
    }

    protected function rules(): array
    {
        $details = array_diff_key(PlaceRules::details(), $this->partListsFacilities() ? ['facilities' => true] : []);

        return [
            ...array_combine(array_map(fn (string $key): string => "form.{$key}", array_keys($details)), $details),
            ...$this->categoryRules(),
            'form.is_active' => ['boolean'],
            ...PlaceRules::hours($this->form),
            ...$this->photoRules(),
            ...($this->placePart()?->rules($this->partForm()) ?? []),
        ];
    }

    protected function validationMessages(): array
    {
        $messages = PlaceRules::detailMessages();

        return [
            ...array_combine(array_map(fn (string $key): string => "form.{$key}", array_keys($messages)), $messages),
            ...$this->categoryMessages(),
            ...PlaceRules::hourMessages(),
            ...$this->photoRuleMessages(),
            ...($this->placePart()?->messages($this->partForm()) ?? []),
        ];
    }

    protected function persist(): ?string
    {
        $place = $this->placeId === null ? null : app(PlaceRepositoryContract::class)->find($this->placeId);

        if ($this->placeId !== null && $place === null) {
            session()->flash('error', 'That place no longer exists.');

            return route('admin.place.index');
        }

        try {
            $saved = app(SavePlaceAction::class)->handle(
                PlaceData::fromArray($this->partListsFacilities() ? [...$this->form, 'facilities' => implode(', ', $place?->facilities ?? [])] : $this->form),
                $place,
                $this->form['image'] instanceof UploadedFile ? $this->form['image'] : null,
                array_values($this->newUploads()),
                $this->removedPhotos,
            );
            $this->savePart($saved);
        } catch (RuntimeException $e) {
            // Only our own refusals are worded for people. A refused picture
            // shows under its own field (WithGuardedUploads).
            if ($e::class !== RuntimeException::class) {
                throw $e;
            }

            $this->addError('incomingPhotos', $e->getMessage());
            $this->focusFirstInvalid();

            return null;
        }

        session()->flash('success', "\"{$saved->name}\" was saved.");

        return route('admin.place.index');
    }

    /** @return array<string, mixed> */
    private function valuesOf(Place $place): array
    {
        $values = ['category_id' => (string) $place->category_id, 'subcategory_id' => (string) $place->subcategory_id, 'price_range' => (string) $place->price_range?->value,
            'facilities' => implode(', ', $place->facilities ?? []), 'is_active' => $place->is_active];

        foreach (['name', 'short_description', 'about', 'phone', 'email', 'whatsapp', 'address_line', 'area', 'city',
            'landmark', 'district', 'state', 'pincode', 'lat', 'lng'] as $key) {
            $values[$key] = (string) $place->{$key};
        }

        foreach ($place->weeklyHours as $day) {
            $prefix = PlaceData::DAYS[$day->weekday];
            $values["{$prefix}_opens"] = substr((string) $day->opens_at, 0, 5);
            $values["{$prefix}_closes"] = substr((string) $day->closes_at, 0, 5);
            $values["{$prefix}_closed"] = $day->is_closed;
        }

        return $values;
    }
}
