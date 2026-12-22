<?php

declare(strict_types=1);

namespace App\Actions\SellerStaff;

use App\Actions\Account\SignOutOtherSessionsAction;
use App\Models\SellerAccount;
use App\Models\SellerStaff;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * The Active switch. Off ends every session and remembered login at once, so
 * switching on again later does not bring an old device back in.
 */
final class SetStaffActiveAction
{
    public function __construct(private readonly SignOutOtherSessionsAction $signOut) {}

    public function handle(SellerStaff $staff, SellerAccount $account, bool $active, User $by): void
    {
        AssignStaffAccessAction::assertOwner($account, $by);

        if ((int) $staff->seller_account_id !== (int) $account->id) {
            throw new InvalidArgumentException('That staff user is not yours.');
        }

        DB::transaction(function () use ($staff, $active): void {
            $staff->user->update(['is_active' => $active]);

            if (! $active) {
                $this->signOut->handle($staff->user, '');
            }
        });
    }
}
