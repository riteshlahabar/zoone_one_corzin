<?php

declare(strict_types=1);

namespace Modules\Admin\Vendor\Livewire;

use App\Enums\BusinessType;
use App\Enums\ItemKind;
use App\Enums\ItemStatus;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\RowAction;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Models\SellerAccount;
use App\Repositories\Contracts\ItemRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;

/**
 * Vendor Management → All Vendors → Vendor Details → Vendor Listings
 * (points 69, 99): every product, food item and service of one vendor's
 * stores, read-only, filtered by business type, store, subcategory, status
 * and availability. Listings are created and edited only in the Seller Panel;
 * from a row admin opens the listing, where it may only deactivate or
 * reactivate it with a reason.
 */
#[Layout('cuba.layouts.master')]
class VendorListings extends DataTable
{
    #[Locked]
    public int $accountId;

    #[Locked]
    public string $vendorName = '';

    public function mount(?int $id = null): void
    {
        $account = $id === null ? null : SellerAccount::query()->with('owner:id,name')->find($id);
        abort_if($account === null, 404);

        $this->accountId = (int) $account->id;
        $this->vendorName = (string) $account->owner->name;

        parent::mount();
    }

    protected function tableQuery(): Builder
    {
        return app(ItemRepositoryContract::class)->query()
            ->with(['seller:id,seller_account_id,is_published,store_name', 'category.parent:id,name'])
            ->whereHas('seller', fn (Builder $store) => $store->where('seller_account_id', $this->accountId));
    }

    protected function tableConfig(): TableConfig
    {
        $account = SellerAccount::query()->with('stores:id,seller_account_id,store_name')->find($this->accountId);

        return TableConfig::make('Listings — '.$this->vendorName)
            ->columns([
                Column::view('image_path', 'Image', 'crud.item-thumb'),
                Column::text('name', 'Listing')->clamp()->sortable()->searchable(),
                Column::text('seller.store_name', 'Store')->clamp()->searchable(),
                Column::text('category.parent.name', 'Category'),
                Column::text('category.name', 'Subcategory')->under('category.parent.name')->searchable(),
                Column::view('price_paise', 'Price', 'admin::listings.price-cell')->sortable(),
                Column::badge('status', 'Status')->sortable(),
                Column::view('is_in_stock', 'Availability', 'admin::listings.availability-cell'),
            ])
            ->filters([
                // No Lodging: its rooms are not items, so none is ever listed here.
                Filter::select('business_type', 'Type', [
                    BusinessType::Product->value => 'Products', BusinessType::Food->value => 'Food items', BusinessType::Service->value => 'Services',
                ])->custom(),
                Filter::select('seller_id', 'Store', $account?->stores->pluck('store_name', 'id')->all() ?? []),
                Filter::select('status', 'Status', ItemStatus::options()),
                Filter::select('availability', 'Availability', ['sellable' => 'On sale now', 'off' => 'Not on sale', 'withdrawn' => 'Deactivated by ZooneOne'])->custom(),
            ])
            ->rowActions([RowAction::view('View')])
            ->defaultSort('created_at', 'desc')
            ->searchPlaceholder('Listing, store or subcategory…')
            ->emptyMessage('This vendor has no listings yet.');
    }

    protected function applyCustomFilter(Builder $query, string $key, mixed $value): void
    {
        $type = $key === 'business_type' ? BusinessType::tryFrom((string) $value) : null;
        $kind = $type?->itemKind();

        if ($type !== null && $kind !== null) {
            $query->where('kind', $kind->value)
                ->whereHas('category', fn (Builder $category) => $category->ofBusinessType($type));

            return;
        }

        if ($key !== 'availability') {
            return;
        }

        match ($value) {
            'sellable' => $query->sellable(),
            'withdrawn' => $query->where('is_stock_blocked', true),
            'off' => $query->where(fn (Builder $q) => $q->whereNot(fn (Builder $on) => $on->sellable())
                ->orWhere(fn (Builder $service) => $service->where('kind', ItemKind::Service->value)->where('is_in_stock', false))),
            default => null,
        };
    }

    protected function handleRowAction(string $key, int $id): void
    {
        $item = app(ItemRepositoryContract::class)->findForAdmin($id);

        if ($key === 'view' && $item !== null && (int) $item->seller?->seller_account_id === $this->accountId) {
            $this->redirectRoute('admin.seller.listing', ['id' => $item->seller_id, 'itemId' => $id], navigate: true);
        }
    }
}
