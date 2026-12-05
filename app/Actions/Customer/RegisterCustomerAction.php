<?php

declare(strict_types=1);

namespace App\Actions\Customer;

use App\Actions\Customer\Data\CustomerRegistrationData;
use App\Enums\UserRole;
use App\Models\User;

/**
 * A shopper opening an account. The role and the active flag come from here and
 * nowhere else, so no form field can decide either.
 *
 * Email uniqueness is the users table's job (it is a unique index) and the form
 * request's message; this action does not re-check what the database enforces.
 */
final class RegisterCustomerAction
{
    public function handle(CustomerRegistrationData $data): User
    {
        return User::query()->create([
            'name' => $data->name,
            'email' => $data->email,
            'phone' => $data->phone,
            // Hashed by the model's 'password' => 'hashed' cast.
            'password' => $data->password,
            'role' => UserRole::Customer->value,
            'is_active' => true,
        ]);
    }
}
