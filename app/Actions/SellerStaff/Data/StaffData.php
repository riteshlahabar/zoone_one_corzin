<?php

declare(strict_types=1);

namespace App\Actions\SellerStaff\Data;

use App\Enums\StaffPermission;

/**
 * What the owner fills in for a staff user. There is no role, account or
 * active flag here: the Actions set those, so posting one changes nothing.
 */
final readonly class StaffData
{
    /**
     * @param  list<int>  $storeIds
     * @param  list<StaffPermission>  $permissions
     */
    public function __construct(
        public string $name,
        public string $phone,
        public string $email,
        public array $storeIds,
        public array $permissions,
        /** Null keeps the password a staff user already has. */
        #[\SensitiveParameter]
        public ?string $password = null,
    ) {}

    /** @param  array<string, mixed>  $input */
    public static function fromArray(array $input): self
    {
        $password = (string) ($input['password'] ?? '');

        return new self(
            name: trim((string) $input['name']),
            phone: trim((string) $input['phone']),
            // The login looks addresses up in lower case.
            email: mb_strtolower(trim((string) $input['email'])),
            storeIds: array_values(array_unique(array_map(intval(...), (array) ($input['store_ids'] ?? [])))),
            // An unknown value is no permission.
            permissions: array_values(array_filter(array_map(
                fn (mixed $value): ?StaffPermission => StaffPermission::tryFrom((string) $value),
                array_unique((array) ($input['permissions'] ?? [])),
            ))),
            password: $password === '' ? null : $password,
        );
    }

    /** @return array{name: string, phone: string, email: string} */
    public function login(): array
    {
        return ['name' => $this->name, 'phone' => $this->phone, 'email' => $this->email];
    }

    /** @return list<string> */
    public function permissionValues(): array
    {
        return array_map(fn (StaffPermission $permission): string => $permission->value, $this->permissions);
    }
}
