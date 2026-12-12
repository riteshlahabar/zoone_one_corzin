<?php

declare(strict_types=1);

namespace App\Actions\Wallet;

use App\Actions\Seller\RecordSellerEventAction;
use App\Enums\SellerEvent;
use App\Enums\UserRole;
use App\Exceptions\WalletException;
use App\Models\SellerBankAccount;
use App\Models\User;
use App\Support\IstDate;
use Illuminate\Support\Facades\DB;

/** An admin confirming a store's bank details are genuine. */
final class VerifyBankAccountAction
{
    /** @throws WalletException */
    public function handle(SellerBankAccount $account, User $by): SellerBankAccount
    {
        if ($by->role !== UserRole::Admin) {
            throw WalletException::notAnAdministrator();
        }

        return DB::transaction(function () use ($account, $by): SellerBankAccount {
            $account->forceFill([
                'verified_at' => IstDate::now(),
                'verified_by' => $by->id,
            ])->save();

            app(RecordSellerEventAction::class)->handle((int) $account->account->stores()->value('id'), SellerEvent::BankVerified, $by, meta: [
                'bank' => $account->bank_name,
                'ifsc' => $account->ifsc,
            ]);

            return $account;
        });
    }
}
