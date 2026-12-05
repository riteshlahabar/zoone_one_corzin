<?php

declare(strict_types=1);

namespace Modules\Customer\Account\Livewire\Concerns;

use App\Actions\Customer\Data\AddressData;
use App\Models\Address;

/**
 * The address form that lives inside the address book's modal: its fields, its
 * per-field rules and per-field messages, and the two ways it is filled (blank
 * for a new address, from a row for a correction).
 *
 * Split out of AddressBook so that component is only about the operations — add,
 * correct, remove, set default — and this is only about one address's fields.
 *
 * `customer_id` and `is_default` are not fields. The owner comes from the
 * signed-in account and the default flag is SetDefaultAddressAction's decision,
 * so neither can arrive from the browser. `makeDefault` below is a *request* to
 * run that Action after saving, not a column the form writes.
 *
 * lat/lng are carried but never typed: the design has no map pin, so a new
 * address stores none, and editing one that has a pin must not silently throw
 * it away.
 */
trait EditsAnAddress
{
    public string $label = 'Home';

    public string $contactName = '';

    public string $contactPhone = '';

    public string $addressLine = '';

    public string $city = '';

    public string $pincode = '';

    public string $lat = '';

    public string $lng = '';

    public bool $makeDefault = false;

    /** @return array<string, mixed> */
    protected function rules(): array
    {
        return [
            'label' => ['required', 'string', 'max:40'],
            'contactName' => ['required', 'string', 'max:150'],
            'contactPhone' => ['required', 'string', 'regex:/^[6-9][0-9]{9}$/'],
            'addressLine' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:80'],
            // An Indian pincode never starts with 0.
            'pincode' => ['required', 'regex:/^[1-9][0-9]{5}$/'],
        ];
    }

    /** @return array<string, string> */
    protected function messages(): array
    {
        return [
            'label.required' => 'Please choose a label for this address.',
            'label.max' => 'A label cannot exceed 40 characters.',
            'contactName.required' => 'Please enter the name the delivery is for.',
            'contactName.max' => 'That name cannot exceed 150 characters.',
            'contactPhone.required' => 'Please enter a mobile number for this address.',
            'contactPhone.regex' => 'Enter a 10-digit mobile number starting with 6, 7, 8 or 9.',
            'addressLine.required' => 'Please enter the flat, building and street.',
            'addressLine.max' => 'The address cannot exceed 255 characters.',
            'city.required' => 'Please enter the city.',
            'city.max' => 'The city cannot exceed 80 characters.',
            'pincode.required' => 'Please enter the 6-digit pincode.',
            'pincode.regex' => 'Enter a valid 6-digit Indian pincode, for example 411001.',
        ];
    }

    /** @return list<string> on-screen order, for the first-invalid highlight */
    protected function fieldOrder(): array
    {
        return ['label', 'contactName', 'addressLine', 'city', 'pincode', 'contactPhone'];
    }

    /** A blank form, pre-named with the account holder as a convenience. */
    protected function blankAddressForm(string $contactName, string $contactPhone): void
    {
        $this->label = 'Home';
        $this->contactName = $contactName;
        $this->contactPhone = $contactPhone;
        $this->addressLine = '';
        $this->city = '';
        $this->pincode = '';
        $this->lat = '';
        $this->lng = '';
        $this->makeDefault = false;
    }

    protected function fillAddressForm(Address $address): void
    {
        $this->label = (string) $address->label;
        $this->contactName = (string) $address->contact_name;
        $this->contactPhone = (string) $address->contact_phone;
        $this->addressLine = (string) $address->address_line;
        $this->city = (string) $address->city;
        $this->pincode = (string) $address->pincode;
        $this->lat = (string) ($address->lat ?? '');
        $this->lng = (string) ($address->lng ?? '');
        $this->makeDefault = (bool) $address->is_default;
    }

    protected function addressData(): AddressData
    {
        return AddressData::fromArray([
            'label' => $this->label,
            'contact_name' => $this->contactName,
            'contact_phone' => $this->contactPhone,
            'address_line' => $this->addressLine,
            'city' => $this->city,
            'pincode' => $this->pincode,
            'lat' => $this->lat,
            'lng' => $this->lng,
        ]);
    }
}
