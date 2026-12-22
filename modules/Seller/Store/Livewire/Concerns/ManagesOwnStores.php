<?php

declare(strict_types=1);

namespace Modules\Seller\Store\Livewire\Concerns;

use App\Enums\BusinessType;
use App\Models\Category;
use App\Models\Seller;
use App\Models\SellerAccount;
use App\Repositories\Contracts\SellerRepositoryContract;
use App\Support\StoreListingCount;
use Modules\Seller\Shell\CurrentStore;
use Modules\Seller\Shell\StoreWords;

/**
 * Store Management screens: only the stores the signed-in user may open, and the
 * figures each row and page shows — read from the database, never typed in
 * (requirement 7). Every action re-resolves the store through the account,
 * so an id from the browser never reaches another seller's store.
 */
trait ManagesOwnStores
{
    private function sellerAccount(): SellerAccount
    {
        $account = app(CurrentStore::class)->account();
        abort_if($account === null, 404);

        return $account;
    }

    private function ownStore(int $id): Seller
    {
        $store = app(CurrentStore::class)->stores()?->with(['category', 'extraCategories'])->whereKey($id)->first();
        abort_if($store === null, 404);

        return $store;
    }

    /** Switch the panel to this store, then open one of its screens (Edit, Manage Listings, Add listing). */
    public function openStore(int $id, string $screen): void
    {
        $store = $this->ownStore($id);
        app(CurrentStore::class)->select((int) $store->id);
        $service = $store->businessType() === BusinessType::Service;

        $route = match ($screen) {
            'edit' => 'seller.store.profile',
            'subscription' => 'seller.subscription.index',
            'add-listing' => $service ? 'seller.service.create' : 'seller.item.create',
            default => $service ? 'seller.service.index' : 'seller.item.index',
        };

        $this->redirectRoute($route, navigate: false);
    }

    /** @return array<string, mixed> What a row and the store page show. */
    private function storeFacts(Seller $store): array
    {
        $count = app(StoreListingCount::class);
        $words = StoreWords::for($store);
        $rates = app(SellerRepositoryContract::class)->commissionByCategory($store);
        $categories = collect([$store->category, ...$store->extraCategories])->filter()
            ->map(fn (Category $c): string => $c->name)->unique()->values()->all();

        return [
            'type' => $store->businessType(),
            'categories' => $categories,
            'listings' => $count->current($store),
            'required' => $count->required(),
            'remaining' => $count->remaining($store),
            'noun' => $count->noun($store),
            'addListing' => $words->addItem,
            // What the store page calls its listings: items, dishes or services.
            'itemsWord' => $words->nouns(),
            'ordersWord' => $words->orders,
            // Read-only for sellers: set by ZooneOne (requirement 13).
            // Point 77: rate and source per marketplace category.
            'commission' => $rates === [] ? 'Not set' : collect($rates)
                ->map(fn (array $r): string => count($rates) > 1 ? $r['category'].': '.$r['label'] : $r['label'])->implode(' · '),
        ];
    }
}
