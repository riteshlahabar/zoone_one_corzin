<?php

declare(strict_types=1);

namespace App\Actions\SellerStaff;

use App\Actions\Account\SignOutOtherSessionsAction;
use App\Exceptions\DeleteBlockedException;
use App\Models\SellerAccount;
use App\Models\SellerStaff;
use App\Models\User;
use App\Repositories\Contracts\SellerStaffRepositoryContract;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Deletes a staff user and its login. Refused once an order, listing or the
 * account history names the user: the record of who did it must stay, so such
 * a user is switched off instead.
 */
final class DeleteStaffAction
{
    public function __construct(
        private readonly SellerStaffRepositoryContract $staff,
        private readonly SignOutOtherSessionsAction $signOut,
    ) {}

    /** @throws DeleteBlockedException */
    public function handle(SellerStaff $staff, SellerAccount $account, User $by): void
    {
        AssignStaffAccessAction::assertOwner($account, $by);

        if ((int) $staff->seller_account_id !== (int) $account->id || ! $staff->user->isSellerStaff()) {
            throw new InvalidArgumentException('That staff user is not yours.');
        }

        if ($this->staff->hasHistory((int) $staff->user_id)) {
            throw DeleteBlockedException::because('user', ['work recorded on orders or products' => 1], 'Switch the user off instead.');
        }

        DB::transaction(function () use ($staff): void {
            $user = $staff->user;
            $this->signOut->handle($user, '');
            $staff->delete();
            $user->delete();
        });
    }
}
