<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\FavouriteStore;
use App\Repositories\Contracts\FavouriteStoreRepositoryContract;
use App\Support\StoreAddress;
use Illuminate\Database\Eloquent\Builder;

final class FavouriteStoreRepository implements FavouriteStoreRepositoryContract
{
    /** What a favourite card shows. No KYC, commission or contact column; the address is for directions. */
    private const SELLER_COLUMNS = 'seller:id,seller_account_id,is_published,store_name,slug,city,status,is_open,cover_path,logo_path,'
        .'delivery_type,category_id,lat,lng,'.StoreAddress::COLUMNS;

    public function listQuery(int $customerId): Builder
    {
        return FavouriteStore::query()
            ->forCustomer($customerId)
            ->leftJoin('sellers', 'sellers.id', '=', 'favourite_stores.seller_id')
            ->leftJoin('places', 'places.id', '=', 'favourite_stores.place_id')
            ->select('favourite_stores.*')
            // Fixed text, never a caller's.
            ->selectRaw(self::NAME.' as store_name')
            ->with([self::SELLER_COLUMNS, 'seller.category:id,name,parent_id,business_type', 'seller.weeklyHours', 'seller.upcomingHolidays'])
            ->with(['place', 'place.category', 'place.subcategory', 'place.weeklyHours'])
            ->orderByDesc('favourite_stores.id');
    }

    public function has(int $customerId, int $sellerId): bool
    {
        return FavouriteStore::query()
            ->forCustomer($customerId)
            ->where('seller_id', $sellerId)
            ->exists();
    }

    public function hasPlace(int $customerId, int $placeId): bool
    {
        return FavouriteStore::query()
            ->forCustomer($customerId)
            ->where('place_id', $placeId)
            ->exists();
    }

    public function countForCustomer(int $customerId): int
    {
        return FavouriteStore::query()->forCustomer($customerId)->count();
    }
}
