<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\UserRole;
use App\Models\User;
use App\Repositories\Contracts\SellerPasswordResetRepositoryContract;
use Closure;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

final class SellerPasswordResetRepository implements SellerPasswordResetRepositoryContract
{
    /** Longer than a verification takes; only a crashed request ever waits it out. */
    private const LOCK_SECONDS = 10;

    public function activeSellerFor(string $email): ?User
    {
        return User::query()
            ->where('email', mb_strtolower(trim($email)))
            ->whereIn('role', UserRole::sellerLogins())
            ->where('is_active', true)
            ->first();
    }

    public function storeCode(User $seller, string $codeHash, int $validMinutes): void
    {
        $expiresAt = Carbon::now()->addMinutes($validMinutes);

        Cache::put($this->key($seller), [
            'hash' => $codeHash,
            'attempts' => 0,
            'expires_at' => $expiresAt->getTimestamp(),
        ], $expiresAt);
    }

    public function hashForAttempt(User $seller, int $maxAttempts): ?string
    {
        $code = Cache::get($this->key($seller));

        if ($code === null || $code['attempts'] >= $maxAttempts) {
            return null;
        }

        $code['attempts']++;

        // The original expiry is kept: an attempt never extends a code's life.
        Cache::put($this->key($seller), $code, Carbon::createFromTimestamp($code['expires_at']));

        return $code['hash'];
    }

    public function forgetCode(User $seller): void
    {
        Cache::forget($this->key($seller));
    }

    public function exclusively(User $seller, Closure $callback): mixed
    {
        return Cache::lock($this->key($seller).':lock', self::LOCK_SECONDS)
            ->block(self::LOCK_SECONDS, $callback);
    }

    /**
     * The address is part of the key, so a code mailed to an old address stops
     * working once the account's email is changed.
     */
    private function key(User $seller): string
    {
        return 'seller-password-reset:'.$seller->id.':'.hash('sha256', (string) $seller->email);
    }
}
