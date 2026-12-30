<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\ProduceGrade;
use App\Models\Enquiry;
use App\Models\TraderProduct;
use App\Repositories\Concerns\MatchesSearchWords;
use App\Repositories\Contracts\TraderProductRepositoryContract;
use App\Trader\TraderOwner;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class TraderProductRepository implements TraderProductRepositoryContract
{
    use MatchesSearchWords;

    public function query(TraderOwner $owner): Builder
    {
        return $owner->scope(TraderProduct::query());
    }

    public function find(int $id, TraderOwner $owner): ?TraderProduct
    {
        return $this->query($owner)->whereKey($id)->first();
    }

    public function findSame(TraderOwner $owner, string $name, ?string $sizeVariety, ProduceGrade $grade): ?TraderProduct
    {
        return $this->query($owner)
            ->where('name', $name)
            ->where('grade', $grade->value)
            ->when($sizeVariety === null,
                fn (Builder $q) => $q->whereNull('size_variety'),
                fn (Builder $q) => $q->where('size_variety', $sizeVariety))
            ->first();
    }

    public function all(TraderOwner $owner): Collection
    {
        return $this->query($owner)->orderBy('id')->get()->toBase();
    }

    public function active(TraderOwner $owner): Collection
    {
        return $this->query($owner)->where('is_active', true)->orderBy('name')->orderBy('id')->get()->toBase();
    }

    public function shelf(TraderOwner $owner, string $search, ?ProduceGrade $grade): Builder
    {
        return $this->query($owner)->where('is_active', true)
            ->when(trim($search) !== '', fn (Builder $q) => $this->whereEveryWord($q, $search, ['name', 'size_variety']))
            ->when($grade !== null, fn (Builder $q) => $q->where('grade', $grade->value))
            ->orderBy('name')->orderBy('id');
    }

    public function activeCountForSeller(int $sellerId): int
    {
        return $this->query(TraderOwner::store($sellerId))->where('is_active', true)->count();
    }

    public function enquiryCount(int $id): int
    {
        return Enquiry::query()->where('trader_product_id', $id)->count();
    }
}
