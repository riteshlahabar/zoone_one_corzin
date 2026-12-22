<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\PhoneOtpPurpose;
use App\Enums\UserRole;
use App\Models\PhoneOtp;
use App\Models\User;
use App\Repositories\Contracts\PhoneOtpRepositoryContract;
use App\Support\IstDate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/** Every query behind mobile codes. The number and the purpose are always bound. */
final class PhoneOtpRepository implements PhoneOtpRepositoryContract
{
    public function customersWithPhone(string $phone): Collection
    {
        return User::query()
            ->where('role', UserRole::Customer->value)
            ->where('phone', $phone)
            ->orderBy('id')
            ->limit(5)
            ->get();
    }

    public function activeCustomer(int $userId, string $phone): ?User
    {
        return $this->customers()->whereKey($userId)->where('phone', $phone)->first();
    }

    public function latestUnconsumed(string $phone, PhoneOtpPurpose $purpose): ?PhoneOtp
    {
        return PhoneOtp::query()
            ->where('phone', $phone)
            ->where('purpose', $purpose->value)
            ->whereNull('consumed_at')
            ->latest('id')
            ->first();
    }

    public function supersede(string $phone, PhoneOtpPurpose $purpose): int
    {
        return PhoneOtp::query()
            ->where('phone', $phone)
            ->where('purpose', $purpose->value)
            ->whereNull('consumed_at')
            ->update(['consumed_at' => IstDate::now()]);
    }

    public function pruneExpired(): int
    {
        return PhoneOtp::query()->where('expires_at', '<', IstDate::now())->delete();
    }

    /** Role and active flag inside the query: no panel account gets a storefront code. */
    private function customers(): Builder
    {
        return User::query()
            ->where('role', UserRole::Customer->value)
            ->where('is_active', true);
    }
}
