<?php

declare(strict_types=1);

namespace Modules\Seller\Store\Livewire\Concerns;

use App\Livewire\Crud\Config\Field;
use App\Models\Seller;
use App\Repositories\Contracts\PincodeRepositoryContract;
use App\Support\IndianStates;
use App\Support\ShopPin;

/**
 * The shop's pin on the map. The browser moves it (zooneone-shop-location.js:
 * from the address, from GPS or by hand); what is saved and checked here is
 * only the two numbers, `form.lat` and `form.lng`, which the map field draws
 * itself. A store whose pincode has no location yet may leave them empty.
 */
trait PlacesTheShop
{
    private function locationField(): Field
    {
        return Field::view('location', 'Pin on the map', 'seller-store::profile-location')
            ->errorPrefixes('form.lat', 'form.lng');
    }

    /** @return array{lat: string, lng: string} */
    private function locationValues(Seller $store): array
    {
        return ['lat' => (string) $store->lat, 'lng' => (string) $store->lng];
    }

    /** @return array<string, list<string>> */
    private function locationRules(): array
    {
        $needed = $this->store()->hasLocation() ? 'required' : 'nullable';

        return [
            'form.lat' => [$needed, 'required_with:form.lng', 'numeric', 'between:-90,90'],
            'form.lng' => [$needed, 'required_with:form.lat', 'numeric', 'between:-180,180'],
        ];
    }

    /** @return array<string, string> */
    private function locationMessages(): array
    {
        return [
            'form.lat.required' => 'Put your shop on the map, or enter its latitude, so customers can find you.',
            'form.lat.required_with' => 'Enter the latitude too: a location needs both numbers.',
            'form.lat.numeric' => 'Latitude must be a number, like 18.5204303.',
            'form.lat.between' => 'Latitude must be between -90 and 90.',
            'form.lng.required' => 'Put your shop on the map, or enter its longitude, so customers can find you.',
            'form.lng.required_with' => 'Enter the longitude too: a location needs both numbers.',
            'form.lng.numeric' => 'Longitude must be a number, like 73.8567437.',
            'form.lng.between' => 'Longitude must be between -180 and 180.',
        ];
    }

    /**
     * What the map field draws.
     *
     * @return array{key: string, pins: list<array<string, mixed>>, centre: ?array{lat: float, lng: float}, own: bool, states: array<string, string>, fields: list<Field>}
     */
    public function mapState(): array
    {
        $store = $this->store();
        $lat = $this->form['lat'] ?? '';
        $lng = $this->form['lng'] ?? '';
        $placed = is_numeric($lat) && is_numeric($lng) && abs((float) $lat) <= 90 && abs((float) $lng) <= 180;
        $middle = $placed ? null : app(PincodeRepositoryContract::class)->located((string) $store->pincode);

        return [
            'key' => trim((string) config('places.google.key')),
            'pins' => $placed ? [['lat' => (float) $lat, 'lng' => (float) $lng, 'title' => $store->store_name]] : [],
            'centre' => $middle === null ? null : ['lat' => (float) $middle->lat, 'lng' => (float) $middle->lng],
            // Only a pin in the middle of its pincode moves without asking.
            'own' => app(ShopPin::class)->isOwn($store),
            'states' => IndianStates::spellings(),
            // step=any: a coordinate is seven decimal places, and the
            // browser default of 1 makes the spinner useless.
            'fields' => [
                Field::number('lat', 'Latitude')->required($store->hasLocation())->width(12)->step('any')->placeholder('18.5204303'),
                Field::number('lng', 'Longitude')->required($store->hasLocation())->width(12)->step('any')->placeholder('73.8567437'),
            ],
        ];
    }
}
