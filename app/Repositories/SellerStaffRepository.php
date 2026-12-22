<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\SellerStaff;
use App\Models\User;
use App\Repositories\Contracts\SellerStaffRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

final class SellerStaffRepository implements SellerStaffRepositoryContract
{
    /**
     * Where a staff user's own work is recorded: table => user column. Deleting
     * the user would blank these, so "who accepted this order" would be lost.
     * A new column a staff user can be written to belongs here; a test compares
     * this list with every foreign key to `users`.
     */
    public const HISTORY = [
        'orders' => 'status_changed_by',
        'items' => 'status_changed_by',
        'seller_account_events' => 'actor_user_id',
        'seller_ledger_entries' => 'created_by',
    ];

    public function queryForAccount(int $accountId): Builder
    {
        $user = fn (string $column) => User::query()->select($column)->whereColumn('users.id', 'seller_staff.user_id');

        return SellerStaff::query()
            ->select('seller_staff.*')
            ->addSelect([
                'name' => $user('name'),
                'email' => $user('email'),
                'phone' => $user('phone'),
                'is_active' => $user('is_active'),
            ])
            ->with('stores:id,store_name')
            ->where('seller_staff.seller_account_id', $accountId);
    }

    public function findForAccount(int $id, int $accountId): ?SellerStaff
    {
        return SellerStaff::query()
            ->with(['user', 'stores:id,store_name'])
            ->where('seller_account_id', $accountId)
            ->find($id);
    }

    public function forUser(int $userId): ?SellerStaff
    {
        return SellerStaff::query()
            ->with(['stores:id', 'account.owner'])
            ->where('user_id', $userId)
            ->first();
    }

    public function hasHistory(int $userId): bool
    {
        foreach (self::HISTORY as $table => $column) {
            if (DB::table($table)->where($column, $userId)->exists()) {
                return true;
            }
        }

        return false;
    }
}
