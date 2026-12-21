<?php

declare(strict_types=1);

namespace App\Actions\SellerStaff;

use App\Actions\SellerStaff\Data\StaffData;
use App\Enums\UserRole;
use App\Models\SellerAccount;
use App\Models\SellerStaff;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** The owner adds a staff user: a login of its own and what it may open. */
final class CreateStaffAction
{
    public function __construct(private readonly AssignStaffAccessAction $access) {}

    public function handle(SellerAccount $account, StaffData $data, User $by): SellerStaff
    {
        AssignStaffAccessAction::assertOwner($account, $by);

        if ($data->password === null) {
            throw new InvalidArgumentException('Set a password for this user.');
        }

        return DB::transaction(function () use ($account, $data, $by): SellerStaff {
            $user = User::query()->create([
                ...$data->login(),
                // Hashed by the model's cast.
                'password' => $data->password,
                'role' => UserRole::SellerStaff->value,
                'is_active' => true,
            ]);

            $staff = (new SellerStaff)->forceFill([
                'seller_account_id' => $account->id,
                'user_id' => $user->id,
                'permissions' => [],
            ]);
            $staff->save();

            return $this->access->handle($staff, $account, $data, $by);
        });
    }
}
