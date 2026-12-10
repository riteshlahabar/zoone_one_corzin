<?php

declare(strict_types=1);

namespace App\Actions\Wallet;

use App\Enums\UserRole;
use App\Exceptions\WalletException;
use App\Models\SellerBankAccount;
use App\Models\User;
use App\Support\IstDate;

/** An admin confirming a store's bank details are genuine. */
final class VerifyBankAccountAction
{
    /** @throws WalletException */
    public function handle(SellerBankAccount $account, User $by): SellerBankAccount
    {
        if ($by->role !== UserRole::Admin) {
            throw WalletException::notAnAdministrator();
        }

        $account->forceFill([
            'verified_at' => IstDate::now(),
            'verified_by' => $by->id,
        ])->save();

        return $account;
    }
}
