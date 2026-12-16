<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\User;
use Closure;

/**
 * Outstanding password reset codes for seller accounts, and the one account
 * lookup a reset needs.
 *
 * Codes live in the cache under their own key, not in `email_otps`: that table
 * holds sign-in codes and has no column saying what a code is for, so a row
 * there would be usable for both. Only a hash is ever stored.
 */
interface SellerPasswordResetRepositoryContract
{
    /**
     * The seller account that address may sign in to, or null. Null is the
     * answer for an unknown address, a customer's, an administrator's and a
     * deactivated seller's alike — the same accounts the seller login refuses.
     */
    public function activeSellerFor(string $email): ?User;

    /** Replaces any earlier code of this seller and restarts its attempts. */
    public function storeCode(User $seller, string $codeHash, int $validMinutes): void;

    /**
     * Counts one attempt and returns the hash to compare with, or null when
     * there is no live code or its attempts are used up.
     */
    public function hashForAttempt(User $seller, int $maxAttempts): ?string;

    /** Drops the code, so it cannot be used again. */
    public function forgetCode(User $seller): void;

    /**
     * Runs the callback while no other request can touch this seller's code,
     * so two requests cannot share one attempt or both use the same code.
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function exclusively(User $seller, Closure $callback): mixed;
}
