<?php

declare(strict_types=1);

namespace App\Actions\Seller\Data;

/**
 * What someone opening a store may state about themselves and it.
 *
 * Deliberately absent, and each for the same reason — a posted field is how a
 * signup promotes itself:
 *   role, is_active   the account's, set by RegisterSellerAction
 *   status            the approval workflow's, Pending until an admin says so
 *   slug              derived from the store name, never typed
 *   lat, lng          the pincode centroid's, never typed
 *   city, state       the centroid's too, so the store and the customers
 *                     measuring distance to it agree on where it is
 *   commission        admin's, through SetSellerCommissionAction
 *
 * gstin and fssai are absent as well, but for a different reason: they belong
 * to KYC, which is a screen of its own the store reaches after signing in.
 */
final readonly class SellerRegistrationData
{
    public function __construct(
        public string $ownerName,
        public string $email,
        public string $phone,
        public string $password,
        public int $superCategoryId,
        public ?int $categoryId,
        public string $storeName,
        public string $addressLine,
        public string $pincode,
    ) {}

    /** @param  array<string, mixed>  $input */
    public static function fromArray(array $input): self
    {
        return new self(
            ownerName: trim((string) $input['owner_name']),
            // Lowercased for the reason the other two front doors do it: the
            // login lookup is case-sensitive under utf8mb4_bin, so a
            // capitalised address saved here would never match at sign-in.
            email: mb_strtolower(trim((string) $input['email'])),
            phone: trim((string) $input['phone']),
            password: (string) $input['password'],
            superCategoryId: (int) $input['super_category_id'],
            categoryId: empty($input['category_id']) ? null : (int) $input['category_id'],
            storeName: trim((string) $input['store_name']),
            addressLine: trim((string) $input['address_line']),
            pincode: trim((string) $input['pincode']),
        );
    }
}
