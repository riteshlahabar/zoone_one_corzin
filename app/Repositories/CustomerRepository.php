<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\UserRole;
use App\Models\User;
use App\Repositories\Contracts\CustomerRepositoryContract;
use Illuminate\Database\Eloquent\Builder;

final class CustomerRepository implements CustomerRepositoryContract
{
    public function listQuery(): Builder
    {
        return User::query()
            ->role(UserRole::Customer)
            // The stores this customer ordered from — the admin list's Seller column.
            ->with('orderedStores:sellers.id,store_name')
            ->withCount('orders')
            // Delivered only. A pending_payment or cancelled order is not money
            // the customer spent, and counting it would make the list disagree
            // with every earnings and settlement figure in the application.
            ->withSum(
                ['orders as delivered_total_rupees' => fn (Builder $q) => $q->payoutEligible()],
                NetOfRefunds::column(NetOfRefunds::GRAND_TOTAL),
            );
    }

    public function find(int $id): ?User
    {
        return User::query()
            ->role(UserRole::Customer)
            ->whereKey($id)
            ->first();
    }
}
