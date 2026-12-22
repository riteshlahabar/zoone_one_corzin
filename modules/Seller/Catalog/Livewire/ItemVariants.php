<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire;

use App\Actions\Catalog\Approval\RemoveOwnVariantAction;
use App\Actions\Catalog\Approval\SaveOwnVariantAction;
use App\Actions\Catalog\Data\VariantData;
use App\Actions\Catalog\SaveItemAttributeValuesAction;
use App\Actions\Catalog\SaveItemVariantAction;
use App\Enums\BusinessType;
use App\Enums\ItemKind;
use App\Exceptions\DeleteBlockedException;
use App\Models\CatalogAttribute;
use App\Models\Item;
use App\Repositories\Contracts\ItemRepositoryContract;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Modules\Seller\Catalog\Livewire\Concerns\EditsWaitingVariants;
use Modules\Seller\Catalog\Livewire\Concerns\HandlesItemPhotos;
use Modules\Seller\Catalog\Livewire\Concerns\ShowsWhatYouReceive;
use Modules\Seller\Catalog\Livewire\Concerns\ValidatesVariant;
use Modules\Seller\Shell\Concerns\StaysOnItsStore;
use Modules\Seller\Shell\CurrentStore;
use Modules\Seller\Shell\StoreWords;

/**
 * The Variations card under the item form. A Variable product's variations
 * are combinations of its subcategory's variation attributes, each with its
 * own original price, selling price, stock, SKU and optional photos, the
 * first being its cover (HandlesItemPhotos). A Simple product's older size or pack variants keep working as before.
 *
 * On an approved product only a price or stock change, or removing a
 * variation, reaches customers at once (SaveOwnVariantAction).
 */
final class ItemVariants extends Component
{
    use EditsWaitingVariants;
    use HandlesItemPhotos;
    use ShowsWhatYouReceive;
    use StaysOnItsStore;
    use ValidatesVariant;

    #[Locked]
    public int $itemId;

    public bool $showForm = false;

    #[Locked]
    public ?int $editingId = null;

    /** @var array{type: string, text: string}|null */
    public ?array $flash = null;

    /** @var array<string, mixed> */
    public array $variant = [];

    public function mount(int $itemId): void
    {
        abort_if($this->product($itemId) === null, 404);
        $this->itemId = $itemId;
        $this->resetVariant();
    }

    public function render(): View
    {
        $live = $this->productOrFail();
        $product = $this->asProposed($live);
        $change = $this->proposal($live);

        return view('seller-catalog::variants', [
            'product' => $product,
            'food' => $product->businessType() === BusinessType::Food,
            'words' => StoreWords::for(app(CurrentStore::class)->withVertical()),
            'variants' => $product->variants()->with(['attributeValues.option', 'images'])->get(),
            'axes' => $this->variationAttributes($product),
            'approved' => $live->isApprovedProduct(),
            'changedIds' => array_keys($change->variants),
            'waiting' => $change->newVariants,
            'refused' => $change->isEmpty() === false && ! $live->hasChangeWaiting(),
        ]);
    }

    public function add(): void
    {
        $this->resetVariant();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $variant = $this->ownVariant($id);

        if ($variant === null) {
            return;
        }

        $this->resetVariant();
        $this->editingId = (int) $variant->id;
        $this->fillFromSaved($variant);
        $this->showForm = true;
    }

    public function cancel(): void
    {
        $this->resetVariant();
    }

    public function save(): void
    {
        $this->resetValidation();
        $product = $this->asProposed($this->productOrFail());
        $existing = $this->editingId === null ? null : $this->ownVariant($this->editingId);

        // Removed in another tab since it was opened.
        if ($this->editingId !== null && $existing === null) {
            $this->notice('danger', 'That variation is no longer on this product.');
            $this->resetVariant();

            return;
        }

        $validator = $this->guardUploads(validator(
            ['variant' => $this->variant, 'photoOrder' => $this->photoOrder, 'newPhotos' => $this->newPhotos],
            $this->rules($product),
            $this->messages($product),
        ));

        if ($validator->fails()) {
            $this->setErrorBag($validator->errors());
            $this->focusFirstInvalid(array_keys($validator->errors()->messages()));

            return;
        }

        try {
            // All or nothing: a refused photo leaves no variation behind.
            $result = app(SaveOwnVariantAction::class)->handle(
                productId: $this->itemId,
                sellerId: $this->storeId(),
                data: VariantData::fromArray($this->variant),
                variant: $existing,
                key: $this->editingKey,
                photos: $product->isVariable() ? $this->orderedPhotos() : null,
            );
        } catch (InvalidArgumentException $e) {
            $this->addError(match ($e->getCode()) {
                SaveItemVariantAction::FIELD_SKU => 'variant.sku',
                SaveItemVariantAction::FIELD_PRICE => 'variant.price_rupees',
                default => $product->isVariable() ? 'variant.options' : 'variant.label',
            }, $e->getMessage());

            return;
        }

        $this->notice('success', match (true) {
            $result !== null && $existing !== null => $result->message((string) $existing->unit_label),
            $result !== null => 'New variation sent to ZooneOne for approval. Customers see it once it is approved.',
            $product->isNewForApproval() => 'Variation saved. ZooneOne approves it together with the product.',
            default => 'Variation saved. Save the item above to send the product for approval.',
        });
        $this->resetVariant();
        $this->dispatch('item-change-saved');
    }

    public function delete(int $id): void
    {
        $variant = $this->ownVariant($id);

        if ($variant === null) {
            return;
        }

        try {
            app(RemoveOwnVariantAction::class)->saved($variant);
            $this->dispatch('item-change-saved');
            $this->notice('success', 'Variation "'.$variant->unit_label.'" removed.');
        } catch (DeleteBlockedException) {
            $this->notice('danger', 'Variation "'.$variant->unit_label.'" has been ordered, so it stays in your order history. Mark it '.StoreWords::for(app(CurrentStore::class)->withVertical())->unavailable.' instead.');
        }
    }

    /** A variation is charged as its product: the product's subcategory and GST rate. */
    protected function receiveItem(): Item
    {
        return $this->asProposed($this->productOrFail());
    }

    /** @return Collection<int, CatalogAttribute> */
    private function variationAttributes(Item $product): Collection
    {
        return $product->isVariable()
            ? app(SaveItemAttributeValuesAction::class)->variationDefinitions((int) $product->category_id)
            : collect();
    }

    /** @param  list<string>  $failed  Scrolls to the first invalid field in on-screen order. */
    private function focusFirstInvalid(array $failed): void
    {
        foreach ($failed as $key) {
            if (str_starts_with($key, 'variant.options.')) {
                $this->dispatch('crud-focus-invalid', field: $key);

                return;
            }
        }

        foreach (['label', 'compare_at_rupees', 'price_rupees', 'stock_qty', 'sku'] as $field) {
            if (in_array("variant.{$field}", $failed, true)) {
                $this->dispatch('crud-focus-invalid', field: "variant-{$field}");

                return;
            }
        }

        // What is left is the photo input or one of its tiles.
        if ($failed !== []) {
            $this->dispatch('crud-focus-invalid', field: str_replace('photoOrder', 'incomingPhotos', $failed[0]));
        }
    }

    private function notice(string $type, string $text): void
    {
        $this->flash = ['type' => $type, 'text' => $text];
    }

    private function resetVariant(): void
    {
        $this->variant = ['label' => '', 'options' => [], 'compare_at_rupees' => '', 'price_rupees' => '', 'sku' => '', 'stock_qty' => '', 'is_in_stock' => true];
        $this->editingId = null;
        $this->editingKey = null;
        $this->showForm = false;
        $this->resetPhotos();
        $this->resetValidation();
    }

    private function ownVariant(int $id): ?Item
    {
        $variant = app(ItemRepositoryContract::class)->findForSeller($id, $this->storeId());

        return $variant !== null && (int) $variant->parent_item_id === $this->itemId ? $variant : null;
    }

    private function product(int $id): ?Item
    {
        $item = app(ItemRepositoryContract::class)->findForSeller($id, $this->storeId());

        return $item !== null && $item->parent_item_id === null && $item->kind === ItemKind::Product ? $item : null;
    }

    private function productOrFail(): Item
    {
        $product = $this->product($this->itemId);
        abort_if($product === null, 404);

        return $product;
    }

    private function storeId(): int
    {
        return (int) app(CurrentStore::class)->orFail()->id;
    }
}
