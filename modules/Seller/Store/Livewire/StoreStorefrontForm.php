<?php

declare(strict_types=1);

namespace Modules\Seller\Store\Livewire;

use App\Actions\Seller\Data\StoreStorefrontData;
use App\Actions\Seller\UpdateStoreStorefrontAction;
use App\Livewire\Crud\Config\Field;
use App\Livewire\Crud\Config\FormConfig;
use App\Models\Seller;
use Livewire\WithFileUploads;

/**
 * What customers see of the store: logo, cover image, description and the
 * average preparation time.
 *
 * Images are validated by mime and size here, per field, and re-checked by
 * UpdateStoreStorefrontAction against the real file before it is stored.
 */
final class StoreStorefrontForm extends StoreSettingsForm
{
    use WithFileUploads;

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
                Field::view('current_images', 'Current images', 'seller-store::storefront-images'),
                Field::file('logo', 'Logo')->width(6)
                    ->hint('Square works best. JPG, PNG or WebP, up to 1 MB.'),
                Field::file('cover', 'Cover image')->width(6)
                    ->hint('Wide, about 1500 × 500. JPG, PNG or WebP, up to 3 MB.'),
                Field::checkbox('remove_logo', 'Remove the current logo')->width(6)
                    ->disabled($store->logo_path === null),
                Field::checkbox('remove_cover', 'Remove the current cover')->width(6)
                    ->disabled($store->cover_path === null),
            ])
            ->section('About your store', [
                Field::textarea('description', 'Description')
                    ->placeholder('What you sell, what you are known for, anything a first-time customer should know.')
                    ->hint('Up to '.UpdateStoreStorefrontAction::DESCRIPTION_MAX.' characters.'),
                Field::number('prep_minutes', 'Average preparation time')->required()->width(4)
                    ->suffix('min')->step('1')
                    ->hint('How long an order usually takes to get ready. Shown to customers.'),
            ])
            ->submitLabel('Save storefront')
            ->cancelRoute('seller.dashboard');
    }

    protected function valuesFrom(Seller $store): array
    {
        return [
            'description' => $store->description ?? '',
            'prep_minutes' => (string) $store->prep_minutes,
            'remove_logo' => false,
            'remove_cover' => false,
        ];
    }

    protected function rules(): array
    {
        $mimes = 'mimes:'.implode(',', UpdateStoreStorefrontAction::MIMES);

        return [
            'form.logo' => ['nullable', 'image', $mimes, 'max:'.UpdateStoreStorefrontAction::LOGO_MAX_KILOBYTES],
            'form.cover' => ['nullable', 'image', $mimes, 'max:'.UpdateStoreStorefrontAction::COVER_MAX_KILOBYTES],
            'form.remove_logo' => ['boolean'],
            'form.remove_cover' => ['boolean'],
            'form.description' => ['nullable', 'string', 'max:'.UpdateStoreStorefrontAction::DESCRIPTION_MAX],
            'form.prep_minutes' => ['required', 'integer', 'min:5', 'max:240'],
        ];
    }

    protected function validationMessages(): array
    {
        return [
            'form.logo.image' => 'The logo must be an image.',
            'form.logo.mimes' => 'Upload the logo as a JPG, PNG or WebP image.',
            'form.logo.max' => 'The logo must be 1 MB or smaller.',
            'form.cover.image' => 'The cover must be an image.',
            'form.cover.mimes' => 'Upload the cover as a JPG, PNG or WebP image.',
            'form.cover.max' => 'The cover image must be 3 MB or smaller.',
            'form.description.max' => 'Keep the description under '.UpdateStoreStorefrontAction::DESCRIPTION_MAX.' characters.',
            'form.prep_minutes.required' => 'Enter how many minutes an order usually takes to prepare.',
            'form.prep_minutes.integer' => 'The preparation time must be a whole number of minutes.',
            'form.prep_minutes.min' => 'The preparation time must be at least 5 minutes.',
            'form.prep_minutes.max' => 'The preparation time cannot exceed 240 minutes.',
        ];
    }

    protected function save(Seller $store): void
    {
        app(UpdateStoreStorefrontAction::class)->handle($store, StoreStorefrontData::fromArray($this->form));
    }
}
