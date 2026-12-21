<?php

declare(strict_types=1);

namespace App\Actions\SellerStaff;

use App\Actions\SellerStaff\Data\StaffData;
use App\Models\SellerAccount;
use App\Models\SellerStaff;
use App\Models\User;
use InvalidArgumentException;

/**
 * Writes the shops and permissions of a staff row. Refuses anybody but the
 * account's owner, and any shop that is not the account's own, whatever the
 * screen in front of it checked.
 */
final class AssignStaffAccessAction
{
    public function handle(SellerStaff $staff, SellerAccount $account, StaffData $data, User $by): SellerStaff
    {
        self::assertOwner($account, $by);

        if ((int) $staff->seller_account_id !== (int) $account->id) {
            throw new InvalidArgumentException('That staff user is not yours.');
        }

        $own = $account->stores()->whereKey($data->storeIds)->pluck('id')->all();

        if ($own === [] || count($own) !== count($data->storeIds)) {
            throw new InvalidArgumentException('Choose at least one of your own shops.');
        }

        if ($data->permissions === []) {
            throw new InvalidArgumentException('Choose at least one thing this user may do.');
        }

        $staff->fill(['permissions' => $data->permissionValues()])->save();
        $staff->stores()->sync($own);

        return $staff->refresh();
    }

    public static function assertOwner(SellerAccount $account, User $by): void
    {
        if (! $by->isSeller() || (int) $account->user_id !== (int) $by->id) {
            throw new InvalidArgumentException('Only the account owner can manage staff.');
        }
    }
}
