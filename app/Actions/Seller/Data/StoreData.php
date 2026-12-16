<?php

declare(strict_types=1);

namespace App\Actions\Seller\Data;

use App\Enums\BusinessType;
use App\Enums\DeliveryType;

/**
 * Add Store (multiple stores): what a seller types for a new store. The
 * account, KYC, GSTIN and bank details are not here — they belong to the
 * seller account and are never asked again (requirement 5).
 */
final readonly class StoreData
{
    /** @param  list<int>  $extraCategoryIds */
    public function __construct(
        public BusinessType $businessType,
        public int $categoryId,
        public array $extraCategoryIds,
        public string $storeName,
        public string $phone,
        public ?string $email,
        public string $addressLine,
        public ?string $addressLine2,
        public ?string $landmark,
        public string $city,
        public string $state,
        public string $pincode,
        public DeliveryType $deliveryType,
        public ?string $fssai,
    ) {}

    /** @param  array<string, mixed>  $input */
    public static function fromArray(array $input): self
    {
        $blank = fn (mixed $v): ?string => trim((string) $v) === '' ? null : trim((string) $v);

        $type = BusinessType::from((string) $input['business_type']);
        // The column needs a value; a service store's is never asked for, shown or used.
        $delivery = $type === BusinessType::Service ? null : DeliveryType::tryFrom((string) ($input['delivery_type'] ?? ''));

        return new self(
            businessType: $type,
            categoryId: (int) $input['category_id'],
            extraCategoryIds: array_values(array_unique(array_map('intval', array_filter((array) ($input['extra_category_ids'] ?? []))))),
            storeName: trim((string) $input['store_name']),
            phone: trim((string) $input['phone']),
            email: $blank($input['email'] ?? null),
            addressLine: trim((string) $input['address_line']),
            addressLine2: $blank($input['address_line_2'] ?? null),
            landmark: $blank($input['landmark'] ?? null),
            city: trim((string) $input['city']),
            state: trim((string) $input['state']),
            pincode: trim((string) $input['pincode']),
            deliveryType: $delivery ?? DeliveryType::Seller,
            fssai: $blank($input['fssai'] ?? null),
        );
    }
}
