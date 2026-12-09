<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire\Concerns;

use App\Enums\DisplayMode;
use App\Enums\ItemStatus;
use App\Models\Item;
use App\Models\Seller;
use App\Repositories\Contracts\CatalogRepositoryContract;
use App\Repositories\Contracts\ItemRepositoryContract;
use Modules\Seller\Shell\CurrentStore;

/**
 * What the product form and the service form share: the signed-in store,
 * its own rows only (findForSeller, so an {id} of another store is a 404),
 * its categories, and the moderation panel's label.
 */
trait LoadsOwnCatalogItem
{
    public string $statusLabel = '';

    public string $statusColour = 'light';

    public ?string $statusReason = null;

    private function syncStatus(?Item $item): void
    {
        $status = $item?->status ?? ItemStatus::Draft;

        $this->statusLabel = $status->label();
        $this->statusColour = $status->colour();
        $this->statusReason = $item?->status_reason;
    }

    private function ownItem(int $id): ?Item
    {
        return app(ItemRepositoryContract::class)->findForSeller($id, (int) $this->store()->id);
    }

    private function store(): Seller
    {
        return app(CurrentStore::class)->orFail();
    }

    private function sellsServices(): bool
    {
        return $this->store()->superCategory?->display_mode === DisplayMode::Service;
    }

    /** @return array<int|string, string> */
    private function categoryOptions(): array
    {
        return app(CatalogRepositoryContract::class)
            ->categoryOptions((int) $this->store()->super_category_id);
    }
}
