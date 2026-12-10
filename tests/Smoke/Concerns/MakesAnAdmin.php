<?php

declare(strict_types=1);

namespace Tests\Smoke\Concerns;

use App\Enums\UserRole;
use App\Models\User;

/** An administrator for Actions that record who decided (seller account history). */
trait MakesAnAdmin
{
    private function anAdmin(): User
    {
        return User::query()->firstOrCreate(
            ['email' => 'kyc-decision-admin@zooneone.test'],
            ['name' => 'KYC Admin', 'password' => 'password', 'role' => UserRole::Admin, 'is_active' => true],
        );
    }
}
