<?php

declare(strict_types=1);

namespace Modules\Seller\Store\Livewire;

use App\Actions\Seller\Data\StoreStorefrontData;
use App\Actions\Seller\UpdateStoreStorefrontAction;
use App\Livewire\Concerns\WithGuardedUploads;
use App\Livewire\Crud\Config\Field;
use App\Livewire\Crud\Config\FormConfig;
use App\Models\Seller;
use App\Pictures\PicturePurpose;
use App\Pictures\PictureStore;
use App\Rules\MinImageSize;
use App\Rules\ProcessablePicture;
use App\Support\DeliveryText;

/**
 * What customers see of the store: logo, cover image, description and, for a
 * store that takes orders, the average preparation time. A service store is
 * booked for a time, so it is not asked one and keeps the value it has.
 *
 * Images are validated by mime and size here, per field, and re-checked by
 * UpdateStoreStorefrontAction against the real file before it is stored.
 */
final class StoreStorefrontForm extends StoreSettingsForm
{
    use WithGuardedUploads;

    /** The store page shows the cover across the full page, up to 1224 px wide. */
    private const COVER_MIN_SIZE = [900, 300];

    protected function routeName(): string
    {
        return 'seller.store.storefront';
    }

    protected function formConfig(): FormConfig
    {
        $store = $this->store();

        return FormConfig::make('Storefront')
            ->subtitle('Your logo, cover and description appear on your store page and store cards.')
            ->section('Images', [
                // Preview, current image, Replace and Remove (rule 5).
                Field::view('logo', 'Logo', 'crud.image-field')->width(6)
                    ->hint('Optional. Square works best. JPG, PNG or WebP. '.PictureStore::HINT),
                Field::view('cover', 'Cover image', 'crud.image-field')->width(6)
                    ->hint('Optional. Wide, about 1500 × 500 px, at least '.implode(' × ', self::COVER_MIN_SIZE).' px. JPG, PNG or WebP. '.PictureStore::HINT),
            ])
            ->section('About your store', [
                Field::textarea('description', 'Description')
                    ->placeholder('What you sell, what you are known for, anything a first-time customer should know.')
                    ->hint('Up to '.UpdateStoreStorefrontAction::DESCRIPTION_MAX.' characters.'),
                ...($this->asksPrepTime() ? [Field::number('prep_minutes', 'Average preparation time')->required()->width(4)
                    ->suffix('min')->step('1')
                    ->hint('How long an order usually takes to get ready. Shown to customers.')] : []),
            ])
            ->submitLabel('Save storefront')
            ->cancelRoute('seller.dashboard');
    }

    protected function valuesFrom(Seller $store): array
    {
        return [
            'description' => $store->description ?? '',
            'prep_minutes' => (string) $store->prep_minutes,
        ];
    }

    protected function uploadLimits(): array
    {
        return ['form.logo' => UpdateStoreStorefrontAction::LOGO_MAX_KILOBYTES, 'form.cover' => UpdateStoreStorefrontAction::COVER_MAX_KILOBYTES];
    }

    protected function rules(): array
    {
        $mimes = 'mimes:'.implode(',', UpdateStoreStorefrontAction::MIMES);

        return [
            'form.logo' => ['nullable', 'image', $mimes, 'max:'.UpdateStoreStorefrontAction::LOGO_MAX_KILOBYTES, new ProcessablePicture(PicturePurpose::StoreLogo)],
            'form.cover' => ['nullable', 'image', $mimes, 'max:'.UpdateStoreStorefrontAction::COVER_MAX_KILOBYTES, new MinImageSize(...self::COVER_MIN_SIZE, label: 'The cover image'), new ProcessablePicture(PicturePurpose::StoreCover)],
            'form.description' => ['nullable', 'string', 'max:'.UpdateStoreStorefrontAction::DESCRIPTION_MAX],
            ...($this->asksPrepTime() ? ['form.prep_minutes' => ['required', 'integer', 'min:5', 'max:240']] : []),
        ];
    }

    protected function validationMessages(): array
    {
        return [
            'form.logo.image' => 'The logo must be an image.',
            'form.logo.mimes' => 'Upload the logo as a JPG, PNG or WebP image.',
            'form.logo.max' => 'The logo must be 10 MB or smaller.',
            'form.cover.image' => 'The cover must be an image.',
            'form.cover.mimes' => 'Upload the cover as a JPG, PNG or WebP image.',
            'form.cover.max' => 'The cover image must be 10 MB or smaller.',
            'form.description.max' => 'Keep the description under '.UpdateStoreStorefrontAction::DESCRIPTION_MAX.' characters.',
            'form.prep_minutes.required' => 'Enter how many minutes an order usually takes to prepare.',
            'form.prep_minutes.integer' => 'The preparation time must be a whole number of minutes.',
            'form.prep_minutes.min' => 'The preparation time must be at least 5 minutes.',
            'form.prep_minutes.max' => 'The preparation time cannot exceed 240 minutes.',
        ];
    }

    protected function save(Seller $store): void
    {
        app(UpdateStoreStorefrontAction::class)->handle($store, StoreStorefrontData::fromArray([
            ...$this->form,
            // Not asked of a service store: the saved value stays as it is.
            ...($this->asksPrepTime() ? [] : ['prep_minutes' => $store->prep_minutes]),
            'remove_logo' => $this->removeImages['logo'],
            'remove_cover' => $this->removeImages['cover'],
        ]));
        $this->removeImages = ['logo' => false, 'cover' => false];
    }

    /** Only a store that takes orders has a preparation time (decision #51). */
    private function asksPrepTime(): bool
    {
        return DeliveryText::appliesTo($this->store());
    }

    /** @var array{logo: bool, cover: bool} ticked by Remove: cleared and the file deleted on save */
    public array $removeImages = ['logo' => false, 'cover' => false];

    /** A newly picked file cancels a pending Remove. */
    public function updatedForm(mixed $value, string $key): void
    {
        if (array_key_exists($key, $this->removeImages)) {
            $this->removeImages[$key] = false;
        }
    }

    /** @return array{model: string, saved: ?string, removeFlag: string, shape: string} for crud.image-field */
    public function imageFieldState(string $key): array
    {
        $store = $this->store();

        return [
            'model' => 'form.'.$key,
            'saved' => $key === 'logo' ? $store->logoUrl() : $store->coverUrl(),
            'removeFlag' => 'removeImages.'.$key,
            'shape' => $key === 'logo' ? 'width:96px;height:96px' : 'width:288px;height:96px',
        ];
    }
}
