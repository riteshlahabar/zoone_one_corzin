<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\StaffPermission;
use App\Enums\UserRole;
use App\Models\Seller;
use App\Models\SellerAccount;
use App\Models\SellerStaff;
use App\Models\User;
use App\Repositories\Contracts\SellerStaffRepositoryContract;
use Illuminate\Database\Eloquent\Builder;

/**
 * The one answer to "whose seller account does this login work in, which of its
 * shops may it open and what may it do there". The owner: their own account,
 * every shop, everything. A staff user: the account in its staff row, the shops
 * and areas the owner ticked, and nothing at all once the login is off, its row
 * is gone or the owner's own login is off.
 *
 * Asked again on every request, so a change by the owner works on the next one.
 */
final class SellerMembership
{
    public function __construct(private readonly SellerStaffRepositoryContract $staff) {}

    /** May this login use the seller panel at all. */
    public function mayEnter(User $user): bool
    {
        if (! $user->canSignIn()) {
            return false;
        }

        return match ($user->role) {
            UserRole::Seller => true,
            UserRole::SellerStaff => (bool) $this->staffRow($user)?->account?->owner?->canSignIn(),
            default => false,
        };
    }

    public function isOwner(?User $user): bool
    {
        return $user?->role === UserRole::Seller;
    }

    public function isStaff(?User $user): bool
    {
        return $user?->role === UserRole::SellerStaff;
    }

    public function may(?User $user, StaffPermission $permission): bool
    {
        return $this->isOwner($user)
            || ($this->isStaff($user) && ($this->staffRow($user)?->allows($permission) ?? false));
    }

    public function account(?User $user): ?SellerAccount
    {
        return match (true) {
            $user === null => null,
            $this->isStaff($user) => $this->staffRow($user)?->account,
            default => SellerAccount::query()->where('user_id', $user->getKey())->first(),
        };
    }

    /**
     * The account's shops this login may open. Null without an account.
     *
     * @return Builder<Seller>|null
     */
    public function stores(?User $user): ?Builder
    {
        $account = $this->account($user);

        if ($account === null) {
            return null;
        }

        return Seller::query()
            ->where('seller_account_id', $account->id)
            ->when($this->isStaff($user), fn (Builder $q) => $q->whereKey($this->staffRow($user)?->stores->modelKeys() ?? []));
    }

    /** Read once per request: a page asks for every menu item and button. */
    private function staffRow(User $user): ?SellerStaff
    {
        $memo = request()->attributes;
        $key = 'seller-staff.'.$user->getKey();

        if (! $memo->has($key)) {
            $memo->set($key, $this->staff->forUser((int) $user->getKey()));
        }

        return $memo->get($key);
    }
}
