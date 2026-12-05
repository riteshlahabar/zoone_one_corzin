<?php

declare(strict_types=1);

namespace App\Actions\Customer\Data;

/**
 * One address as the customer typed it.
 *
 * `customer_id` and `is_default` are absent on purpose: the owner comes from
 * the signed-in account and the default is SetDefaultAddressAction's decision,
 * so neither can arrive as a form field.
 *
 * lat/lng are optional — a typed address has no pin until the customer drops
 * one, and ServiceabilityChecker falls back to the pincode when they are null.
 */
final readonly class AddressData
{
    public function __construct(
        public string $label,
        public string $contactName,
        public string $contactPhone,
        public string $addressLine,
        public string $city,
        public string $pincode,
        public ?string $lat,
        public ?string $lng,
    ) {}

    /** @param  array<string, mixed>  $input */
    public static function fromArray(array $input): self
    {
        return new self(
            label: trim((string) $input['label']),
            contactName: trim((string) $input['contact_name']),
            contactPhone: trim((string) $input['contact_phone']),
            addressLine: trim((string) $input['address_line']),
            city: trim((string) $input['city']),
            pincode: trim((string) $input['pincode']),
            lat: self::coordinate($input['lat'] ?? null),
            lng: self::coordinate($input['lng'] ?? null),
        );
    }

    /** @return array<string, mixed> */
    public function toAttributes(): array
    {
        return [
            'label' => $this->label,
            'contact_name' => $this->contactName,
            'contact_phone' => $this->contactPhone,
            'address_line' => $this->addressLine,
            'city' => $this->city,
            'pincode' => $this->pincode,
            'lat' => $this->lat,
            'lng' => $this->lng,
        ];
    }

    /** An empty map field is no pin, not a pin at 0°N 0°E. */
    private static function coordinate(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
