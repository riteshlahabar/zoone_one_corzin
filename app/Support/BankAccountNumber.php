<?php

declare(strict_types=1);

namespace App\Support;

/** A bank account number as typed or pasted from a passbook, reduced to what is checked and saved. */
final class BankAccountNumber
{
    /** Removes spaces, hyphens and the invisible characters a paste brings along; anything else stays to be refused. */
    public static function clean(mixed $typed): string
    {
        return is_scalar($typed) ? (string) preg_replace('/[\s\p{Z}\p{Pd}\p{Cf}]+/u', '', (string) $typed) : '';
    }
}
