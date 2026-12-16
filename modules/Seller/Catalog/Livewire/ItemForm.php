<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire;

use App\Actions\Catalog\Data\ItemData;
use App\Actions\Catalog\PublishOwnItemAction;
use App\Actions\Catalog\SyncItemVariantsAction;
use App\Actions\Catalog\UpsertItemAction;
use App\Enums\ItemKind;
use App\Enums\ProductType;
use App\Livewire\Crud\Config\Field;
use App\Livewire\Crud\Config\FormConfig;
use App\Livewire\Crud\ResourceForm;
use App\Models\Item;
use App\Repositories\Contracts\GstRateRepositoryContract;
use App\Support\ItemSlug;
use App\Support\SpecificationList;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Modules\Seller\Catalog\Livewire\Concerns\CollectsNewVariants;
use Modules\Seller\Catalog\Livewire\Concerns\HandlesItemAttributes;
use Modules\Seller\Catalog\Livewire\Concerns\HandlesItemExtras;
use Modules\Seller\Catalog\Livewire\Concerns\HandlesItemPhotos;
use Modules\Seller\Catalog\Livewire\Concerns\LoadsOwnCatalogItem;
use Modules\Seller\Catalog\Livewire\Concerns\PicksSubcategory;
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
    use CollectsNewVariants, HandlesItemAttributes, HandlesItemExtras, HandlesItemPhotos, LoadsOwnCatalogItem, PicksSubcategory, ValidatesItemForm;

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
                'is_in_stock' => true, 'kind' => ItemKind::Product->value, 'product_type' => ProductType::Simple->value];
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
        // Type and subcategory first: they decide which fields the form has.
        $this->form['product_type'] = $item->product_type->value;
        $this->form['category_id'] = $this->subcategoryValue($item);
        $this->fillForm($this->valuesFrom($item));
        $this->loadAttributes($item);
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
        $variable = $this->variableForm();
        // Decision #58: the Food form is the Product form without SKU, MRP
        // wording or a stock count, and with a preparation time.
        $food = $this->foodForm();
        $legacyVariants = ! $variable && $this->existingVariantCount() > 0;
        $gst = Field::select('gst_rate_id', 'GST rate', app(GstRateRepositoryContract::class)->options())->width(4)
            ->placeholder('Use the category default')
            ->hint('Price already includes GST. No GSTIN on your store means no GST is charged.');

        $config = FormConfig::make($this->isEditing() ? 'Edit item' : 'Add item')
            ->subtitle('Your item goes live on the storefront as soon as you save it.')
            ->section('Basic details', [
                ...$this->kindFields(),
                Field::text('name', 'Item name')->required()->width(6)
                    ->placeholder($food ? 'Paneer Butter Masala' : 'Green Capsicum'),
                $this->subcategoryField(),
                Field::textarea('short_description', 'Short description')->width(6)->rows(2)
                    ->placeholder($food ? 'Soft paneer in a rich, creamy tomato gravy.' : 'Crisp green capsicum, farm fresh.')
                    ->hint('Optional. One or two lines shown near the name.'),
                ...$this->foodTypeFields(),
            ], 'What the item is and where customers find it.', 'fa-solid fa-tag');

        if (($specifications = $this->attributeSectionFields()) !== []) {
            $config->section('Specifications', $specifications,
                'Details ZooneOne set up for this subcategory.', 'fa-solid fa-list-check');
        }

        $config->section($food ? 'Portions' : 'Product type', [
            Field::select('product_type', $food ? 'Portions' : 'Product type', $food ? [
                ProductType::Simple->value => 'One portion — one price',
                ProductType::Variable->value => 'Several portions — such as Half and Full',
            ] : [
                ProductType::Simple->value => 'Simple — one price and stock',
                ProductType::Variable->value => 'Variable — variations such as size or colour',
            ])->required()->width(6)->live()
                ->hint($food ? 'Each portion has its own price.' : 'A variable product has no price or stock of its own: each variation has them.'),
        ], null, 'fa-solid fa-shapes');

        $config->section($food ? 'Price & availability' : 'Price & stock', $variable
            ? [$gst, ...($food ? [$this->prepField()] : []), ...$this->extraPriceFields()]
            : [
                Field::text('unit_label', $food ? 'Portion' : 'Selling unit')->required()->width(4)
                    ->placeholder($food ? '1 plate' : '1 kg')
                    ->hint($food ? 'What one serving is: 1 plate, 6 pieces, 500 ml.' : 'What one of these is: 1 kg, 500 ml, 1 plate.'),
                Field::money('compare_at_rupees', $food ? 'Original price' : 'Original price (MRP)')->width(4)
                    ->hint('Optional. Shown struck through, with the discount worked out.'),
                Field::money('price_rupees', 'Selling price')->required()->width(4),
                ...($food ? [] : [Field::text('sku', 'SKU')->width(4)
                    ->hint('Optional. Your own code, unique in your store.')]),
                $gst,
                ...$this->stockFields(),
                ...$this->extraPriceFields(),
            ], match (true) {
                $variable && $food => 'The price and availability are set on each portion.',
                $variable => 'Price, stock and SKU are set on each variation.',
                $food => 'The price of one portion, and whether you are serving it.',
                default => 'The price and stock of this item.',
            }, 'fa-solid fa-indian-rupee-sign');

        if ($variable) {
            $config->section($food ? 'Portions and prices' : 'Variations', [
                Field::view('variations', 'Variations', 'seller-catalog::variations-field')->errorPrefixes('newVariants'),
            ], $food ? 'Each portion you serve, with its own price.' : 'Add only the combinations you sell, each with its own price, stock and SKU.', 'fa-solid fa-layer-group');
        } elseif ($legacyVariants) {
            $config->section('Older sizes or packs', [
                Field::view('variants', 'Other sizes or packs', 'seller-catalog::variants-field'),
            ], 'Added before variable products existed. They keep selling as they are.', 'fa-solid fa-layer-group');
        }

        $config
            ->section('Photos', [
                Field::view('photos', 'Product photos', 'seller-catalog::photos-field'),
            ], 'Up to 8 photos, JPG, PNG or WebP, 10 MB each. We reduce them automatically. The first photo is the main image.', 'fa-solid fa-images')
            ->section('Product page', $this->productPageFields(),
                'What customers read in the Description, Specifications and Delivery & Returns tabs.',
                'fa-solid fa-file-lines')
            ->section('Status', [
                Field::view('status', 'Status', 'seller-catalog::review-field'),
            ], null, 'fa-solid fa-circle-check')
            ->submitLabel($this->isEditing() ? 'Save item' : 'Create item')
            ->cancelRoute('seller.item.index');

        // Variations (or older sizes and packs), once the product exists.
        if ($this->isEditing() && ($variable || $legacyVariants)) {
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

        if (($problem = $this->typeChangeProblem($item)) !== null) {
            $this->addError('form.product_type', $problem);
            $this->focusFirstInvalid();

            return null;
        }

        if (($problem = $this->subcategoryChangeProblem($item)) !== null) {
            $this->addError('form.category_id', $problem);
            $this->focusFirstInvalid();

            return null;
        }

        $data = ItemData::fromArray([
            ...$this->form,
            // A Variable product's own price, stock and SKU are not entered:
            // SyncItemVariantsAction keeps them from its variations.
            ...($this->variableForm() ? ['price_rupees' => '0', 'unit_label' => '', 'sku' => '', 'stock_qty' => '0', 'compare_at_rupees' => ''] : []),
            // Each form writes only its own fields (decision #58): food has no
            // SKU or stock count, and only food has a preparation time.
            ...($this->foodForm()
                ? ['sku' => '', ...($this->variableForm() ? [] : ['stock_qty' => ''])]
                : ['prep_minutes' => '']),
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
        $upserted = app(UpsertItemAction::class)->handle($data, $item);
        $this->persistAttributes($upserted);
        $this->persistNewVariants($upserted);
        $saved = $publish->handle($upserted->refresh(), auth()->user());
        // Variations follow the product's name, subcategory and status.
        app(SyncItemVariantsAction::class)->handle($saved);
        $this->persistPhotos($saved);

        // Publishing is where the store is asked for a plan: the item is kept
        // as a draft and the seller is taken to choose one.
        session()->flash('success', '"'.$saved->name.'" saved'
            .($saved->status->canSell() ? '. It shows to customers while your store is published.' : '.')
            .($item === null && $saved->isVariable() ? ' Add or change variations in the Variations card below.' : ''));

        // Saved anyway: selling below cost is the seller's call, not an error.
        if ($saved->sellsBelowCost()) {
            session()->flash('warning', 'The purchase price of "'.$saved->name.'" is higher than its selling price.');
        }

        return route('seller.item.edit', ['id' => $saved->id]);
    }

    /** Another subcategory has its own specifications and variation options. */
    public function updatedFormCategoryId(): void
    {
        $this->keepApplicableAttributes();
        $this->keepApplicableVariationOptions();
    }

    protected function formKind(): ItemKind
    {
        return ItemKind::Product;
    }

    protected function variableForm(): bool
    {
        return ($this->form['product_type'] ?? '') === ProductType::Variable->value;
    }

    /** Type changes never delete variations silently (point 50, decision 12). */
    private function typeChangeProblem(?Item $item): ?string
    {
        if ($item === null || $item->product_type->value === ($this->form['product_type'] ?? '')) {
            return null;
        }

        $count = $item->variants()->count();

        if ($count === 0) {
            return null;
        }

        return $item->isVariable()
            ? "Remove its {$count} variations first, in the Variations card below, to make it a simple product."
            : "Remove its {$count} older sizes or packs first, in the card below, to make it a variable product.";
    }

    /** A Variable product's variations are built on its subcategory's attributes. */
    private function subcategoryChangeProblem(?Item $item): ?string
    {
        if ($item === null || ! $item->isVariable() || (int) $item->category_id === (int) ($this->form['category_id'] ?? 0)) {
            return null;
        }

        return $item->variants()->exists()
            ? 'Its variations use the options of its current subcategory. Remove them first to move it to another subcategory.'
            : null;
    }

    /** @return array<string, mixed> */
    private function valuesFrom(Item $item): array
    {
        return [
            'category_id' => $this->subcategoryValue($item),
            'name' => $item->name,
            'unit_label' => $item->unit_label,
            'price_rupees' => $item->isVariable() ? '' : $item->price()->toRupees(),
            'compare_at_rupees' => $item->originalPrice()?->toRupees() ?? '',
            'short_description' => $item->short_description ?? '',
            'product_type' => $item->product_type->value,
            // A food item never carries a SKU or stock count back into its form.
            'sku' => $this->foodForm() ? '' : ($item->sku ?? ''),
            'description' => $item->description ?? '',
            'specifications' => SpecificationList::toText($item->specifications),
            'return_policy' => $item->return_policy ?? '',
            'is_in_stock' => (bool) $item->is_in_stock,
            'stock_qty' => $item->stock_qty === null || $this->foodForm() ? '' : (string) $item->stock_qty,
            'prep_minutes' => $item->prep_minutes === null ? '' : (string) $item->prep_minutes,
            'gst_rate_id' => $item->gst_rate_id === null ? '' : (string) $item->gst_rate_id,
            ...$this->extraValuesFrom($item),
        ];
    }
}
