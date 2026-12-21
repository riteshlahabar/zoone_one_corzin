<?php

declare(strict_types=1);

namespace Modules\Seller\Store\Livewire\Concerns;

use App\Livewire\Crud\Config\Field;
use App\Models\Seller;
use App\Support\IndianStates;
use App\Support\Pincode;
use Illuminate\Validation\Rule;

/**
 * A store's address, asked in the one standard order on Add Store and on the
 * store profile. All of it is required except the landmark. A store saved
 * before the area and district were asked is told so when it next saves.
 */
trait EditsStoreAddress
{
    /** @return list<Field> */
    private function addressFields(): array
    {
        return [
            Field::text('address_line', 'Address')->required()->width(12)->placeholder('Shop number, building, street'),
            Field::text('address_line_2', 'Area / locality')->required()->width(6)->placeholder('Shivajinagar'),
            Field::text('city', 'City / village')->required()->width(6),
            Field::text('landmark', 'Landmark')->width(6)->placeholder('Near …')->hint('Optional.'),
            Field::text('district', 'District')->required()->width(6),
            Field::select('state', 'State', IndianStates::options())->required()->width(6)
                ->placeholder('Select state / union territory'),
            Field::text('pincode', 'Pincode')->required()->width(6)->placeholder('411001'),
        ];
    }

    /** @return array<string, string> */
    private function addressValues(Seller $store): array
    {
        return [
            'address_line' => $store->address_line,
            'address_line_2' => $store->address_line_2 ?? '',
            'city' => $store->city,
            'landmark' => $store->landmark ?? '',
            'district' => $store->district ?? '',
            'state' => IndianStates::canonical((string) $store->state) ?? $store->state,
            'pincode' => $store->pincode,
        ];
    }

    /** @return array<string, list<mixed>> */
    private function addressRules(): array
    {
        return [
            'form.address_line' => ['required', 'string', 'max:255'],
            'form.address_line_2' => ['required', 'string', 'max:255'],
            'form.city' => ['required', 'string', 'max:80'],
            'form.landmark' => ['nullable', 'string', 'max:150'],
            'form.district' => ['required', 'string', 'max:120'],
            'form.state' => ['required', 'string', Rule::in(IndianStates::ALL)],
            // One definition of this regex in the app — App\Support\Pincode.
            // The store's pincode is what the customer-side location filter
            // falls back to, so the two must agree on what a pincode is.
            'form.pincode' => ['required', 'string', Pincode::RULE],
        ];
    }

    /** @return array<string, string> */
    private function addressMessages(): array
    {
        return [
            'form.address_line.required' => 'Please enter the address: shop number, building and street.',
            'form.address_line.max' => 'The address cannot exceed 255 characters.',
            'form.address_line_2.required' => 'Please enter the area or locality of the shop.',
            'form.address_line_2.max' => 'The area or locality cannot exceed 255 characters.',
            'form.city.required' => 'Please enter the city or village.',
            'form.city.max' => 'The city or village cannot exceed 80 characters.',
            'form.landmark.max' => 'A landmark cannot exceed 150 characters.',
            'form.district.required' => 'Please enter the district of the shop.',
            'form.district.max' => 'The district cannot exceed 120 characters.',
            'form.state.required' => 'Please choose the state or union territory.',
            'form.state.in' => 'Choose a state or union territory from the list.',
            'form.pincode.required' => 'Please enter the 6-digit pincode.',
            'form.pincode.regex' => Pincode::MESSAGE,
        ];
    }
}
