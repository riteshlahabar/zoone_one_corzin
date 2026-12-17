<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire;

use App\Actions\Catalog\Data\VariantData;
use App\Actions\Catalog\DeleteItemVariantAction;
use App\Actions\Catalog\SaveItemAttributeValuesAction;
use App\Actions\Catalog\SaveItemVariantAction;
use App\Enums\BusinessType;
use App\Exceptions\DeleteBlockedException;
use App\Models\CatalogAttribute;
use App\Models\Item;
use App\Repositories\Contracts\ItemRepositoryContract;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Modules\Seller\Catalog\Livewire\Concerns\HandlesItemPhotos;
use Modules\Seller\Catalog\Livewire\Concerns\ValidatesVariant;
use Modules\Seller\Shell\CurrentStore;

/**
 * The Variations card under the item form. A Variable product's variations
 * are combinations of its subcategory's variation attributes, each with its
 * own original price, selling price, stock, SKU and optional photos, the
 * first being its cover (HandlesItemPhotos). A Simple product's older size or pack variants keep working as before.
 */
final class ItemVariants extends Component
{
    use HandlesItemPhotos;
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
        $product = $this->productOrFail();

        return view('seller-catalog::variants', [
            'product' => $product,
            'food' => $product->businessType() === BusinessType::Food,
            'variants' => $product->variants()->with(['attributeValues.option', 'images'])->get(),
            'axes' => $this->variationAttributes($product),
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
        $this->variant = [
            'label' => $variant->unit_label,
            'options' => $variant->attributeValues()->pluck('attribute_option_id', 'attribute_id')
                ->map(fn ($id) => (string) $id)->all(),
            'compare_at_rupees' => $variant->originalPrice()?->toRupees() ?? '',
            'price_rupees' => $variant->price()->toRupees(),
            'sku' => $variant->sku ?? '',
            'stock_qty' => $variant->stock_qty === null ? '' : (string) $variant->stock_qty,
            'is_in_stock' => (bool) $variant->is_in_stock,
        ];
        $this->loadPhotos($variant);
        $this->showForm = true;
    }

    public function cancel(): void
    {
        $this->resetVariant();
    }

    public function save(): void
    {
        $this->resetValidation();
        $product = $this->productOrFail();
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
            $saved = DB::transaction(function () use ($product, $existing): Item {
                $saved = app(SaveItemVariantAction::class)->handle($product, VariantData::fromArray($this->variant), $existing);

                if ($product->isVariable()) {
                    $this->persistPhotos($saved);
                }

                return $saved;
            });
        } catch (InvalidArgumentException $e) {
            $this->addError(match ($e->getCode()) {
                SaveItemVariantAction::FIELD_SKU => 'variant.sku',
                SaveItemVariantAction::FIELD_PRICE => 'variant.price_rupees',
                default => $product->isVariable() ? 'variant.options' : 'variant.label',
            }, $e->getMessage());

            return;
        }

        $this->notice('success', 'Variation "'.$saved->unit_label.'" saved.');
        $this->resetVariant();
    }

    public function delete(int $id): void
    {
        $variant = $this->ownVariant($id);

        if ($variant === null) {
            return;
        }

        try {
            app(DeleteItemVariantAction::class)->handle($variant);
            $this->notice('success', 'Variation "'.$variant->unit_label.'" removed.');
        } catch (DeleteBlockedException) {
            $this->notice('danger', 'Variation "'.$variant->unit_label.'" has been ordered, so it stays in your order history. Switch it out of stock instead.');
        }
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

        return $item !== null && $item->parent_item_id === null ? $item : null;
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
