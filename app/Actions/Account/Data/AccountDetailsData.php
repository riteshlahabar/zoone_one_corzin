<?php

declare(strict_types=1);

namespace App\Actions\Account\Data;

/**
 * The three things an account holder may change about their own login.
 *
 * Deliberately absent: `role`, `is_active` and `password`. Role and activation
 * are admin decisions, and the password has its own Action because it needs
 * the current one proved first. A seller cannot promote itself by posting a
 * field that is not in this object.
 */
final readonly class AccountDetailsData
{
    public function __construct(
        public string $name,
        public string $email,
        public ?string $phone,
    ) {}

    /** @param  array<string, mixed>  $input */
    public static function fromArray(array $input): self
    {
        $phone = trim((string) ($input['phone'] ?? ''));

        return new self(
            name: trim((string) $input['name']),
            // Lowercased: the login lookup is case-sensitive on MySQL's utf8mb4_bin
            // collation, so "A@b.com" saved here would lock the account out.
            email: mb_strtolower(trim((string) $input['email'])),
            phone: $phone === '' ? null : $phone,
        );
    }

    /** @return array<string, mixed> */
    public function toAttributes(): array
    {
        return [
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
        ];
    }
}
