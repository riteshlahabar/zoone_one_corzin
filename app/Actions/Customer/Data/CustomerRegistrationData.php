<?php

declare(strict_types=1);

namespace App\Actions\Customer\Data;

/**
 * What a customer may state about themselves when signing up.
 *
 * Deliberately absent: `role` and `is_active`. The role is the action's to set,
 * not the form's — a posted role field is how a signup becomes an admin.
 */
final readonly class CustomerRegistrationData
{
    public function __construct(
        public string $name,
        public string $email,
        public ?string $phone,
        public string $password,
    ) {}

    /** @param  array<string, mixed>  $input */
    public static function fromArray(array $input): self
    {
        $phone = trim((string) ($input['phone'] ?? ''));

        return new self(
            name: trim((string) $input['name']),
            // Lowercased for the same reason the panels do it: the login lookup
            // is case-sensitive under utf8mb4_bin, so a capitalised address
            // saved here would never match again at sign-in.
            email: mb_strtolower(trim((string) $input['email'])),
            phone: $phone === '' ? null : $phone,
            password: (string) $input['password'],
        );
    }
}
