<?php

declare(strict_types=1);

namespace App\Actions\Wallet;

use App\Models\Seller;
use App\Models\SellerAccount;
use App\Models\SellerBankAccount;
use App\Support\BankAccountNumber;
use App\Support\IfscCode;

/**
 * A store saving its own bank details. Input is validated by the screen.
 *
 * Any change to a verified account clears the verification: money must never
 * go to an account ZooneOne has not checked. Saving the same values again
 * changes nothing, so it keeps the tick.
 */
final class SaveBankAccountAction
{
    /** @param  array{account_holder: string, account_number: string, ifsc: string, bank_name: string, branch?: ?string, upi_id: ?string}  $details */
    /** @param  Seller|SellerAccount  $seller  one bank account per seller account */
    public function handle(Seller|SellerAccount $seller, array $details): SellerBankAccount
    {
        $account = SellerBankAccount::query()->firstOrNew(['seller_account_id' => $seller instanceof SellerAccount ? $seller->id : $seller->seller_account_id]);

        $account->fill([
            'account_holder' => trim($details['account_holder']),
            'account_number' => BankAccountNumber::clean($details['account_number']),
            'ifsc' => IfscCode::clean($details['ifsc']),
            'bank_name' => trim($details['bank_name']),
            'branch' => ($branch = trim((string) ($details['branch'] ?? ''))) === '' ? null : $branch,
            'upi_id' => ($upi = trim((string) ($details['upi_id'] ?? ''))) === '' ? null : $upi,
        ]);

        if ($account->exists && $account->isDirty() && $account->isVerified()) {
            $account->forceFill(['verified_at' => null, 'verified_by' => null]);
        }

        $account->save();

        return $account;
    }
}
