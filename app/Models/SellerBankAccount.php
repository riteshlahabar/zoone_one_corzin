<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A store's bank account for withdrawals. The account number is encrypted at
 * rest and hidden from serialisation; screens show masked_account_number.
 *
 * verified_at / verified_by are not fillable: VerifyBankAccountAction sets
 * them and SaveBankAccountAction clears them on any edit.
 */
#[Fillable(['seller_account_id', 'account_holder', 'account_number', 'ifsc', 'bank_name', 'branch', 'upi_id'])]
#[Hidden(['account_number'])]
class SellerBankAccount extends Model
{
    /** Four letters, a zero, six letters or digits — the RBI IFSC shape. */
    public const IFSC_PATTERN = '/^[A-Z]{4}0[A-Z0-9]{6}$/';

    /** 9 to 18 digits covers every Indian bank's account numbering. */
    public const ACCOUNT_PATTERN = '/^[0-9]{9,18}$/';

    /** name@handle, the UPI virtual payment address shape. */
    public const UPI_PATTERN = '/^[A-Za-z0-9._-]{2,64}@[A-Za-z][A-Za-z0-9]{1,30}$/';

    protected function casts(): array
    {
        return [
            'account_number' => 'encrypted',
            'verified_at' => 'datetime',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(SellerAccount::class, 'seller_account_id');
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function isVerified(): bool
    {
        return $this->verified_at !== null;
    }

    /** XXXXXX1234 — only the last four digits are ever shown. */
    protected function maskedAccountNumber(): Attribute
    {
        return Attribute::get(function (): string {
            $number = (string) $this->account_number;

            return str_repeat('X', max(strlen($number) - 4, 0)).substr($number, -4);
        });
    }
}
