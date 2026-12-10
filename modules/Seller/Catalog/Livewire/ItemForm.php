<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire;

use App\Actions\Catalog\Data\ItemData;
use App\Actions\Catalog\PublishOwnItemAction;
use App\Actions\Catalog\SyncItemVariantsAction;
use App\Actions\Catalog\UpsertItemAction;
use App\Enums\ItemKind;
use App\Livewire\Crud\Config\Field;
use App\Livewire\Crud\Config\FormConfig;
use App\Livewire\Crud\ResourceForm;
use App\Models\Item;
use App\Repositories\Contracts\GstRateRepositoryContract;
use App\Support\ItemSlug;
use App\Support\SpecificationList;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\WithFileUploads;
use Modules\Seller\Catalog\Livewire\Concerns\CollectsNewVariants;
use Modules\Seller\Catalog\Livewire\Concerns\HandlesItemExtras;
use Modules\Seller\Catalog\Livewire\Concerns\HandlesItemPhotos;
use Modules\Seller\Catalog\Livewire\Concerns\LoadsOwnCatalogItem;
use Modules\Seller\Catalog\Livewire\Concerns\ValidatesItemForm;

/**
 * Add or edit one of this store's own items. Create and edit are one screen,
 * because they validate the same fields and call the same Action.
 *
 * Three things a seller cannot do here, by construction rather than by rule:
 *
 *  - Reach another store's row. The edit route carries an `{id}`, so it is the
 *    one seller screen that could be an IDOR; mount() loads through
 *    findForSeller(), which simply does not return someone else's item.
 *  - Choose the store. seller_id comes from the session, never from the form.
 *  - Pick a status. Status is not a field and ItemData holds none; a save
 *    publishes a draft through PublishOwnItemAction, and never revives a row
 *    ZooneOne has taken down.
 */
#[Layout('cuba.layouts.master')]
final class ItemForm extends ResourceForm
{
    use CollectsNewVariants, HandlesItemExtras, HandlesItemPhotos, LoadsOwnCatalogItem, ValidatesItemForm, WithFileUploads;

    public ?int $itemId = null;

    public function mount(?int $id = null): void
    {
        // A Services store adds services on their own form.
        if ($id === null && ! $this->storeSells(ItemKind::Product)) {
            $this->redirectRoute('seller.service.create', navigate: true);

            return;
        }

        $this->form = $this->blankForm();

        if ($id === null) {
            $this->form = [...$this->form, ...$this->extraValuesFrom(null),
                'is_in_stock' => true, 'kind' => ItemKind::Product->value];
            $this->syncStatus(null);

            return;
        }

        $item = $this->ownItem($id);

        // 404, not 403: a store has no business learning the row exists.
        abort_if($item === null, 404);

        // The item's own kind decides the form, whatever the store sells now.
        if ($item->kind === ItemKind::Service) {
            $this->redirectRoute('seller.service.edit', ['id' => $id], navigate: true);

            return;
        }

        $this->itemId = (int) $item->id;
        $this->fillForm($this->valuesFrom($item));
        $this->loadPhotos($item);
        $this->syncStatus($item);
    }

    public function render(): View
    {
        $title = $this->isEditing() ? 'Edit item' : 'Add item';

        return parent::render()->layoutData([
            'pageTitle' => $title,
            'breadcrumbs' => [
                ['label' => 'Catalog', 'route' => 'seller.item.index'],
                ['label' => $title],
            ],
        ]);
    }

    public function isEditing(): bool
    {
        return $this->itemId !== null;
    }

    protected function formConfig(): FormConfig
    {
        $config = FormConfig::make($this->isEditing() ? 'Edit item' : 'Add item')
            ->subtitle('Your item goes live on the storefront as soon as you save it.')
            ->section('Basic details', [
                ...$this->kindFields(),
                Field::text('name', 'Item name')->required()->width(6)
                    ->placeholder('Green Capsicum'),
                Field::select('category_id', 'Category', $this->categoryOptions())->required()->width(6)
                    ->hint('Only categories inside your own store category are listed.'),
                ...$this->foodTypeFields(),
            ], 'What the item is and where customers find it.', 'fa-solid fa-tag')
            ->section('Photos', [
                Field::view('photos', 'Product photos', 'seller-catalog::photos-field'),
            ], 'Up to 8 photos, JPG, PNG or WEBP, 2 MB each. The first photo is the cover.', 'fa-solid fa-images')
            ->section('Price & stock', [
                Field::text('unit_label', 'Selling unit')->required()->width(4)
                    ->placeholder('1 kg')
                    ->hint('What one of these is: 1 kg, 500 ml, 1 plate.'),
                Field::money('price_rupees', 'Price')->required()->width(4),
                Field::text('sku', 'SKU')->width(4)
                    ->hint('Optional. Your own code for this item.'),
                Field::select('gst_rate_id', 'GST rate', app(GstRateRepositoryContract::class)->options())->width(4)
                    ->placeholder('Use the category default')
                    ->hint('Price already includes GST. No GSTIN on your store means no GST is charged.'),
                ...$this->stockFields(),
                ...$this->extraPriceFields(),
            ], 'The price and stock of the main option.', 'fa-solid fa-indian-rupee-sign')
            ->section('Variants', [
                Field::view('variants', 'Other sizes or packs', 'seller-catalog::variants-field'),
            ], 'Optional. Sell the same product in more sizes or packs, each with its own price and stock.',
                'fa-solid fa-layer-group')
            ->section('Product page', $this->productPageFields(),
                'What customers read in the Description, Specifications and Delivery & Returns tabs.',
                'fa-solid fa-file-lines')
            ->section('Status', [
                Field::view('status', 'Status', 'seller-catalog::review-field'),
            ], null, 'fa-solid fa-circle-check')
            ->submitLabel($this->isEditing() ? 'Save item' : 'Create item')
            ->cancelRoute('seller.item.index');

        // Other sizes or packs, once the product exists.
        if ($this->isEditing()) {
            $config->after('seller-catalog::variants-panel', ['itemId' => $this->itemId]);
        }

        return $config;
    }

    protected function persist(): ?string
    {
        $store = $this->store();
        $item = $this->itemId === null ? null : $this->ownItem($this->itemId);

        // An edit of a row that stopped being ours between load and save.
        if ($this->itemId !== null && $item === null) {
            session()->flash('error', 'That item is no longer in your catalog.');

            return route('seller.item.index');
        }

        $data = ItemData::fromArray([
            ...$this->form,
            // Always the signed-in store. The form carries no field for this.
            'seller_id' => (int) $store->id,
            // This screen only ever writes products; UpsertItemAction refuses
            // one for a store that does not sell them.
            'kind' => ItemKind::Product,
            // Not a form field: kept on edit so the item's URL never moves,
            // and made from the name on create.
            'slug' => $item?->slug ?? app(ItemSlug::class)->free((string) $this->form['name'], (int) $store->id),
        ]);

        $publish = app(PublishOwnItemAction::class);
        $saved = $publish->handle(
            app(UpsertItemAction::class)->handle($data, $item),
            auth()->user(),
        );

        $this->persistPhotos($saved);
        $this->persistNewVariants($saved);
        app(SyncItemVariantsAction::class)->handle($saved);

        // Publishing is where the store is asked for a plan: the item is kept
        // as a draft and the seller is taken to choose one.
        if ($publish->waitsOnSubscription($saved)) {
            session()->flash('warning', '"'.$saved->name.'" is saved as a draft. '
                .'Choose a subscription plan to publish it on the storefront.');

            return route('seller.subscription.index');
        }

        session()->flash('success', '"'.$saved->name.'" saved'
            .($saved->status->canSell() ? ' and live on the storefront.' : '.')
            .($item === null ? ' Add more sizes or packs any time in the Variants card below.' : ''));

        // Saved anyway: selling below cost is the seller's call, not an error.
        if ($saved->sellsBelowCost()) {
            session()->flash('warning', 'The purchase price of "'.$saved->name.'" is higher than its selling price.');
        }

        return route('seller.item.edit', ['id' => $saved->id]);
    }

    protected function formKind(): ItemKind
    {
        return ItemKind::Product;
    }

    /** @return array<string, mixed> */
    private function valuesFrom(Item $item): array
    {
        return [
            'category_id' => (string) $item->category_id,
            'name' => $item->name,
            'unit_label' => $item->unit_label,
            'price_rupees' => $item->price()->toRupees(),
            'sku' => $item->sku ?? '',
            'description' => $item->description ?? '',
            'specifications' => SpecificationList::toText($item->specifications),
            'return_policy' => $item->return_policy ?? '',
            'is_in_stock' => (bool) $item->is_in_stock,
            'stock_qty' => $item->stock_qty === null ? '' : (string) $item->stock_qty,
            'gst_rate_id' => $item->gst_rate_id === null ? '' : (string) $item->gst_rate_id,
            ...$this->extraValuesFrom($item),
        ];
    }
}
