<?php

declare(strict_types=1);

namespace Modules\Seller\Store\Livewire;

use App\Actions\Seller\Data\StoreDeliveryData;
use App\Actions\Seller\UpdateStoreDeliveryAction;
use App\Enums\ItemKind;
use App\Livewire\Crud\Config\Field;
use App\Livewire\Crud\Config\FormConfig;
use App\Models\Seller;
use App\Support\SellerItemKinds;
use Modules\Seller\Shell\Concerns\UsesStoreWords;

/**
 * Where the store sits and how far around it the store will serve.
 *
 * This is the seller narrowing its own reach. An admin widening or capping a
 * zone is a different decision and goes through UpdateSellerZoneAction, which
 * also carries the trading window — this screen deliberately does not.
 */
final class StoreZoneForm extends StoreSettingsForm
{
    use UsesStoreWords;

    protected function routeName(): string
    {
        return 'seller.store.zone';
    }

    protected function formConfig(): FormConfig
    {
        // A pincode new to our list has no location yet, so neither has the store.
        $placed = $this->store()->hasLocation();

        $form = FormConfig::make($this->words()->zone)
            ->subtitle(($this->sellsServices() ? 'Where your shop is on the map.' : 'How customers get their order, and where your shop is on the map.')
                ." Where you sell is set on My store → {$this->words()->areas}.");

        // A service is booked, not delivered, so its store is not asked how.
        if (! $this->sellsServices()) {
            $form->section('Fulfilment', [
                Field::checkbox('offers_delivery', 'Home delivery')->width(6)
                    ->hint('You deliver to the customer.'),
                Field::checkbox('offers_pickup', 'Pickup')->width(6)
                    ->hint('The customer collects from your shop. Keep at least one on.'),
            ]);
        }

        return $form
            ->section('Shop location', [
                // step=any: a coordinate is seven decimal places, and the
                // browser default of 1 makes the spinner useless.
                Field::number('lat', 'Latitude')->required($placed)->width(6)
                    ->step('any')->placeholder('18.5204303'),
                Field::number('lng', 'Longitude')->required($placed)->width(6)
                    ->step('any')->placeholder('73.8567437')
                    ->hint(($placed ? '' : 'Optional: your shop has no map location yet, so customers see no distance. ').'Open your shop in Google Maps, long-press the pin and paste the two numbers it shows.'),
            ])
            ->submitLabel($this->sellsServices() ? 'Save location' : 'Save zone')
            ->cancelRoute('seller.dashboard');
    }

    protected function valuesFrom(Seller $store): array
    {
        return [
            ...$this->fulfilment($store),
            'lat' => (string) $store->lat,
            'lng' => (string) $store->lng,
        ];
    }

    protected function rules(): array
    {
        return [
            ...($this->sellsServices() ? [] : [
                'form.offers_delivery' => ['boolean'],
                // Both off would leave a store with no way to hand over an order.
                'form.offers_pickup' => ['boolean', 'accepted_if:form.offers_delivery,false'],
            ]),
            'form.lat' => [$this->store()->hasLocation() ? 'required' : 'nullable', 'required_with:form.lng', 'numeric', 'between:-90,90'],
            'form.lng' => [$this->store()->hasLocation() ? 'required' : 'nullable', 'required_with:form.lat', 'numeric', 'between:-180,180'],
        ];
    }

    protected function validationMessages(): array
    {
        return [
            'form.offers_pickup.accepted_if' => 'Turn on home delivery, pickup or both — customers need a way to get their order.',
            'form.lat.required' => 'Enter your shop latitude so customers nearby can find you.',
            'form.lat.required_with' => 'Enter the latitude too: a location needs both numbers.',
            'form.lng.required_with' => 'Enter the longitude too: a location needs both numbers.',
            'form.lat.numeric' => 'Latitude must be a number, like 18.5204303.',
            'form.lat.between' => 'Latitude must be between -90 and 90.',
            'form.lng.required' => 'Enter your shop longitude so customers nearby can find you.',
            'form.lng.numeric' => 'Longitude must be a number, like 73.8567437.',
            'form.lng.between' => 'Longitude must be between -180 and 180.',
        ];
    }

    protected function save(Seller $store): void
    {
        app(UpdateStoreDeliveryAction::class)->handle($store, StoreDeliveryData::fromArray(
            // Not asked on a service store: whatever is stored stays.
            $this->sellsServices() ? [...$this->form, ...$this->fulfilment($store)] : $this->form,
        ));
    }

    /** @return array{offers_delivery: bool, offers_pickup: bool} */
    private function fulfilment(Seller $store): array
    {
        return [
            'offers_delivery' => $store->delivery_type->allowsDelivery(),
            'offers_pickup' => $store->delivery_type->allowsPickup(),
        ];
    }

    private function sellsServices(): bool
    {
        return ! SellerItemKinds::allows($this->store(), ItemKind::Product);
    }
}
