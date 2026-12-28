<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire;

use App\Enums\ItemKind;
use App\Enums\ProductType;
use App\Livewire\Concerns\SavesPicturesWithRecord;
use App\Livewire\Crud\ResourceForm;
use App\Models\Item;
use App\Support\Approval\ProductContents;
use App\Support\Approval\ProposedProduct;
use App\Support\ItemFiling;
use App\Support\SpecificationText;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Modules\Seller\Catalog\Livewire\Concerns\BuildsItemFormConfig;
use Modules\Seller\Catalog\Livewire\Concerns\CollectsNewVariantPhotos;
use Modules\Seller\Catalog\Livewire\Concerns\CollectsNewVariants;
use Modules\Seller\Catalog\Livewire\Concerns\HandlesItemAttributes;
use Modules\Seller\Catalog\Livewire\Concerns\HandlesItemExtras;
use Modules\Seller\Catalog\Livewire\Concerns\HandlesItemPhotos;
use Modules\Seller\Catalog\Livewire\Concerns\LoadsOwnCatalogItem;
use Modules\Seller\Catalog\Livewire\Concerns\PicksSellingUnit;
use Modules\Seller\Catalog\Livewire\Concerns\PicksSubcategory;
use Modules\Seller\Catalog\Livewire\Concerns\ReturnsToList;
use Modules\Seller\Catalog\Livewire\Concerns\SavesOwnProduct;
use Modules\Seller\Catalog\Livewire\Concerns\ShowsWaitingChange;
use Modules\Seller\Catalog\Livewire\Concerns\ShowsWhatYouReceive;
use Modules\Seller\Catalog\Livewire\Concerns\ValidatesItemForm;
use Modules\Seller\Shell\Concerns\StaysOnItsStore;
use Modules\Seller\Shell\Concerns\UsesStoreWords;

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
 *    sends a product to ZooneOne for approval (SavesOwnProduct), and never
 *    revives a row ZooneOne has taken down.
 */
#[Layout('cuba.layouts.master')]
final class ItemForm extends ResourceForm
{
    use BuildsItemFormConfig, CollectsNewVariantPhotos, CollectsNewVariants, HandlesItemAttributes, HandlesItemExtras;
    use HandlesItemPhotos {
        uploadLimits as private itemPhotoLimits;
    }
    use LoadsOwnCatalogItem, PicksSellingUnit, PicksSubcategory, ReturnsToList, SavesOwnProduct, SavesPicturesWithRecord;
    use ShowsWaitingChange, ShowsWhatYouReceive, StaysOnItsStore, UsesStoreWords, ValidatesItemForm;

    #[Locked]
    public ?int $itemId = null;

    public function mount(?int $id = null): void
    {
        $this->refuseStoreWithoutItems();

        // A Services store adds services on their own form.
        if ($id === null && ! $this->storeSells(ItemKind::Product)) {
            $this->redirectRoute('seller.service.create', navigate: true);

            return;
        }

        $this->form = $this->blankForm();

        if ($id === null) {
            $this->form = [...$this->form, ...$this->extraValuesFrom(null),
                'is_in_stock' => true, 'kind' => ItemKind::Product->value, 'product_type' => ProductType::Simple->value];
            $this->syncStatus(null);

            return;
        }

        $item = $this->ownItem($id);

        // 404, not 403: a store has no business learning the row exists.
        // A variation is edited from its product, never as an item of its own.
        abort_if($item === null || $item->parent_item_id !== null, 404);

        // The item's own kind decides the form, whatever the store sells now.
        if ($item->kind === ItemKind::Service) {
            $this->redirectRoute('seller.service.edit', ['id' => $id], navigate: true);

            return;
        }

        $this->itemId = (int) $item->id;
        // Type and subcategory first: they decide which fields the form has.
        // A change waiting for approval, or refused, is what the seller goes on editing.
        $change = $this->proposalFor($item);
        $shown = ProposedProduct::of($item, $change);
        $this->form['product_type'] = $shown->product_type->value;
        $this->form['category_id'] = $this->subcategoryValue($shown);
        $this->fillForm($this->valuesFrom($shown));
        $this->loadAttributes($item, $change?->attributes);
        $this->removeStaleAttributes = $change?->removeStale ?? false;
        $this->loadPhotoPaths($change?->photos ?? ProductContents::photos($item));
        $this->syncStatus($item);
    }

    public function render(): View
    {
        $words = $this->words();
        $title = $this->isEditing() ? $words->editItem : $words->addItem;

        return parent::render()->layoutData([
            'pageTitle' => $title,
            'breadcrumbs' => [
                ['label' => $words->catalogGroup, 'route' => 'seller.item.index'],
                ['label' => $title],
            ],
        ]);
    }

    public function isEditing(): bool
    {
        return $this->itemId !== null;
    }

    /** Another subcategory has its own specifications and variation options. */
    public function updatedFormCategoryId(): void
    {
        $this->resetValidation('form.category_id');
        $this->keepApplicableAttributes();
        $this->keepApplicableVariationOptions();
    }

    /** The options of a variation or portion belong to the subcategory; a simple product may go without one. */
    protected function subcategoryNeededFor(): ?string
    {
        $food = $this->foodForm();
        $rows = $food ? 'portions' : 'variations';

        if ($this->existingVariantCount() > 0) {
            return "This {$this->words()->product} has {$rows}, and they depend on the subcategory. Please choose its subcategory again, or remove the {$rows} first.";
        }

        if (! $this->variableForm()) {
            return null;
        }

        return $this->subcategoryChoices() !== [] ? ItemFiling::variationsNeedSubcategory($food)
            : ($food ? 'Portions, such as Half and Full,' : 'Size, colour and other options').' depend on the subcategory, and '
                .($this->storeCategoryName() ?? 'your store').' has none yet. Please contact ZooneOne to add one, or '
                .($food ? 'choose one portion.' : 'make it a simple product.');
    }

    /** Only variants, or a dish's portions, need one: said before the seller chooses them (owner, 28-12-2026). */
    protected function optionalSubcategoryNote(): string
    {
        return 'Subcategory is required for '.($this->foodForm() ? 'portions.' : 'variants (size, colour).');
    }

    /** The type decides whether a subcategory is needed. A Simple product has no variation rows, so a file refused in one must not hold it back. */
    public function updatedFormProductType(): void
    {
        $this->resetValidation('form.category_id');

        if (! $this->variableForm()) {
            $this->forgetFailedVariantPhotos();
        }
    }

    protected function uploadLimits(): array
    {
        return [...$this->itemPhotoLimits(), 'variationPhotos.*' => self::PHOTO_MAX_KB];
    }

    protected function formKind(): ItemKind
    {
        return ItemKind::Product;
    }

    protected function listRoute(): string
    {
        return 'seller.item.index';
    }

    /** The price is for the item as typed: its subcategory and GST rate decide the commission. */
    protected function receiveItem(): Item
    {
        return $this->receiveItemAsTyped((int) ($this->form['gst_rate_id'] ?? 0) ?: null);
    }

    protected function variableForm(): bool
    {
        return ($this->form['product_type'] ?? '') === ProductType::Variable->value;
    }

    /** @return array<string, mixed> */
    private function valuesFrom(Item $item): array
    {
        return [
            'category_id' => $this->subcategoryValue($item),
            'name' => $item->name,
            ...$this->unitValuesFrom($item),
            'price_rupees' => $item->isVariable() ? '' : $item->price()->toRupees(),
            'compare_at_rupees' => $item->originalPrice()?->toRupees() ?? '',
            'short_description' => $item->short_description ?? '',
            'product_type' => $item->product_type->value,
            // A food item never carries a SKU or stock count back into its form.
            'sku' => $this->foodForm() ? '' : ($item->sku ?? ''),
            'description' => $item->description ?? '',
            'specifications' => SpecificationText::forEditor($item->specifications),
            'return_policy' => $item->return_policy ?? '',
            'is_in_stock' => (bool) $item->is_in_stock,
            'stock_qty' => $item->stock_qty === null || $this->foodForm() ? '' : (string) $item->stock_qty,
            'prep_minutes' => $item->prep_minutes === null ? '' : (string) $item->prep_minutes,
            'gst_rate_id' => $item->gst_rate_id === null ? '' : (string) $item->gst_rate_id,
            ...$this->extraValuesFrom($item),
        ];
    }
}
