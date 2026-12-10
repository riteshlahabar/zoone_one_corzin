<?php

declare(strict_types=1);

namespace Modules\Seller\Store\Livewire;

use App\Actions\Seller\Data\StoreDeliveryData;
use App\Actions\Seller\UpdateStoreDeliveryAction;
use App\Livewire\Crud\Config\Field;
use App\Livewire\Crud\Config\FormConfig;
use App\Models\Seller;

/**
 * Where the store sits and how far around it the store will serve.
 *
 * This is the seller narrowing its own reach. An admin widening or capping a
 * zone is a different decision and goes through UpdateSellerZoneAction, which
 * also carries the trading window — this screen deliberately does not.
 */
final class StoreZoneForm extends StoreSettingsForm
{
    protected function routeName(): string
    {
        return 'seller.store.zone';
    }

    protected function formConfig(): FormConfig
    {
        return FormConfig::make('Delivery zone')
            ->subtitle('Customers outside this radius will not see your store. Keep it to the area you can actually reach.')
            ->section('Fulfilment', [
                Field::checkbox('offers_delivery', 'Home delivery')->width(3)
                    ->hint('You deliver to the customer.'),
                Field::checkbox('offers_pickup', 'Pickup')->width(3)
                    ->hint('The customer collects from your shop. Keep at least one on.'),
                Field::number('zone_radius_km', 'Service radius')
                    ->required()->width(6)->suffix('km')->step('0.1')
                    ->hint('Between 0.5 and 50 km.'),
            ])
            ->section('Shop location', [
                // step=any: a coordinate is seven decimal places, and the
                // browser default of 1 makes the spinner useless.
                Field::number('lat', 'Latitude')->required()->width(6)
                    ->step('any')->placeholder('18.5204303'),
                Field::number('lng', 'Longitude')->required()->width(6)
                    ->step('any')->placeholder('73.8567437')
                    ->hint('Open your shop in Google Maps, long-press the pin and paste the two numbers it shows.'),
            ])
            ->submitLabel('Save zone')
            ->cancelRoute('seller.dashboard');
    }

    protected function valuesFrom(Seller $store): array
    {
        return [
            'offers_delivery' => $store->delivery_type->allowsDelivery(),
            'offers_pickup' => $store->delivery_type->allowsPickup(),
            'zone_radius_km' => (string) $store->zone_radius_km,
            'lat' => (string) $store->lat,
            'lng' => (string) $store->lng,
        ];
    }

    protected function rules(): array
    {
        return [
            'form.offers_delivery' => ['boolean'],
            // Both off would leave a store with no way to hand over an order.
            'form.offers_pickup' => ['boolean', 'accepted_if:form.offers_delivery,false'],
            // The column is decimal(5,2); 50 km is the operational cap for v1.
            'form.zone_radius_km' => ['required', 'numeric', 'min:0.5', 'max:50'],
            'form.lat' => ['required', 'numeric', 'between:-90,90'],
            'form.lng' => ['required', 'numeric', 'between:-180,180'],
        ];
    }

    protected function validationMessages(): array
    {
        return [
            'form.offers_pickup.accepted_if' => 'Turn on home delivery, pickup or both — customers need a way to get their order.',
            'form.zone_radius_km.required' => 'Enter how many kilometres around your shop you serve.',
            'form.zone_radius_km.numeric' => 'The radius must be a number of kilometres, like 5 or 7.5.',
            'form.zone_radius_km.min' => 'The radius must be at least 0.5 km.',
            'form.zone_radius_km.max' => 'The radius cannot exceed 50 km.',
            'form.lat.required' => 'Enter your shop latitude so customers nearby can find you.',
            'form.lat.numeric' => 'Latitude must be a number, like 18.5204303.',
            'form.lat.between' => 'Latitude must be between -90 and 90.',
            'form.lng.required' => 'Enter your shop longitude so customers nearby can find you.',
            'form.lng.numeric' => 'Longitude must be a number, like 73.8567437.',
            'form.lng.between' => 'Longitude must be between -180 and 180.',
        ];
    }

    protected function save(Seller $store): void
    {
        app(UpdateStoreDeliveryAction::class)->handle($store, StoreDeliveryData::fromArray($this->form));
    }
}
