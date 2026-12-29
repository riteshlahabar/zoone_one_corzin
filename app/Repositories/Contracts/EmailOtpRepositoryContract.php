<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Enums\EmailOtpPurpose;
use App\Models\EmailOtp;
use App\Models\User;

/**
 * Login codes, and the account lookups that code login needs.
 *
 * The account lookups live here rather than on CustomerRepositoryContract on
 * purpose: that contract states it is the admin console's, every method scoped
 * for a screen that may show any customer. These answer a different question
 * — "may this address sign in here" — and keep the role inside the query, so a
 * seller's address can never be mailed a storefront code, nor a customer's a
 * seller one.
 */
interface EmailOtpRepositoryContract
{
    /**
     * The newest unconsumed code of this purpose for an address, whatever its
     * state. Expiry and the attempt ceiling are the Action's to judge, not the query's:
     * "your code has expired" and "that code is wrong" are different messages
     * to a customer, and a query that filtered expiry away could only say the
     * second.
     */
    public function latestUnconsumed(string $email, EmailOtpPurpose $purpose): ?EmailOtp;

    /**
     * Marks every outstanding code of this purpose for an address consumed, so
     * asking for a new one kills the old. Returns how many were closed.
     */
    public function supersede(string $email, EmailOtpPurpose $purpose): int;

    /**
     * The account with that address that a code of this purpose is for, switched
     * off or not. Null is the answer for an unknown address and another role's
     * alike — the caller must not be able to tell which.
     */
    public function accountFor(string $email, EmailOtpPurpose $purpose): ?User;

    /** The same account, but only while it is active: the one a code may sign in. */
    public function activeAccountFor(string $email, EmailOtpPurpose $purpose): ?User;

    /** Drops rows whose code expired before the given cutoff. */
    public function pruneExpired(): int;
}
