<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\SellerStatus;
use App\Models\Seller;
use App\Repositories\Contracts\SellerRepositoryContract;
use Illuminate\Database\Eloquent\Builder;

final class SellerRepository implements SellerRepositoryContract
{
    public function query(): Builder
    {
        return Seller::query()
            ->with(['owner:id,name,email', 'superCategory:id,name'])
            ->withCount([
                'documents',
                'documents as unverified_documents_count' => fn (Builder $q) => $q->whereNull('verified_at'),
            ]);
    }

    public function find(int $id): ?Seller
    {
        return Seller::query()->find($id);
    }

    public function findForReview(int $id): ?Seller
    {
        return Seller::query()
            ->with([
                'owner:id,name,email,phone',
                'superCategory:id,name,requires_prescription',
                'categories:id,name',
                'documents',
                'statusChangedBy:id,name',
            ])
            ->find($id);
    }

    public function slugExists(string $slug, ?int $ignoreId = null): bool
    {
        return Seller::query()
            ->where('slug', $slug)
            ->when($ignoreId !== null, fn (Builder $q) => $q->whereKeyNot($ignoreId))
            ->exists();
    }

    public function countsByStatus(): array
    {
        $counts = Seller::query()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->all();

        $all = [];

        foreach (SellerStatus::cases() as $status) {
            $all[$status->value] = (int) ($counts[$status->value] ?? 0);
        }

        return $all;
    }

    public function pendingKycCount(): int
    {
        return Seller::query()
            ->status(SellerStatus::Pending)
            ->count();
    }

    public function countWithStatus(SellerStatus $status): int
    {
        return Seller::query()->status($status)->count();
    }
}
