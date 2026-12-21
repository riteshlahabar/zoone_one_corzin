<?php

declare(strict_types=1);

namespace App\Actions\SellerStaff;

use App\Actions\Account\ChangeAccountPasswordAction;
use App\Actions\Account\SignOutOtherSessionsAction;
use App\Actions\SellerStaff\Data\StaffData;
use App\Models\SellerAccount;
use App\Models\SellerStaff;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * The owner edits a staff user. A new password signs that user out everywhere;
 * new shops or permissions apply from its next request without that.
 */
final class UpdateStaffAction
{
    public function __construct(
        private readonly AssignStaffAccessAction $access,
        private readonly ChangeAccountPasswordAction $changePassword,
        private readonly SignOutOtherSessionsAction $signOut,
    ) {}

    public function handle(SellerStaff $staff, SellerAccount $account, StaffData $data, User $by): SellerStaff
    {
        return DB::transaction(function () use ($staff, $account, $data, $by): SellerStaff {
            $staff = $this->access->handle($staff, $account, $data, $by);
            $staff->user->update($data->login());

            if ($data->password !== null) {
                $this->signOut->handle($this->changePassword->handle($staff->user, $data->password), '');
            }

            return $staff;
        });
    }
}
