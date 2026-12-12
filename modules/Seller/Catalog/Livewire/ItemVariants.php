<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire;

use App\Actions\Catalog\Data\VariantData;
use App\Actions\Catalog\DeleteItemVariantAction;
use App\Actions\Catalog\SaveItemAttributeValuesAction;
use App\Actions\Catalog\SaveItemVariantAction;
use App\Actions\Catalog\SaveVariantImageAction;
use App\Enums\BusinessType;
use App\Exceptions\DeleteBlockedException;
use App\Models\CatalogAttribute;
use App\Models\Item;
use App\Repositories\Contracts\ItemRepositoryContract;
use App\Support\ItemPhotoUrl;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use Livewire\Component;
use Livewire\WithFileUploads;
use Modules\Seller\Shell\CurrentStore;

/**
 * The Variations card under the item form. A Variable product's variations
 * are combinations of its subcategory's variation attributes, each with its
 * own original price, selling price, stock, SKU and optional image. A Simple
 * product's older size or pack variants keep working as before.
 */
final class ItemVariants extends Component
{
    use WithFileUploads;

    private const MAX_RUPEES = 42949672;

    public int $itemId;

    public bool $showForm = false;

    public ?int $editingId = null;

    /** @var array{type: string, text: string}|null */
    public ?array $flash = null;

    /** @var array<string, mixed> */
    public array $variant = [];

    /** @var UploadedFile|null A new image for the variation being edited. */
    public $image = null;

    public bool $removeImage = false;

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
            'variants' => $product->variants()->with('attributeValues.option')->get(),
            'axes' => $this->variationAttributes($product),
            'currentImage' => $this->editingId === null ? null : ItemPhotoUrl::for($this->ownVariant($this->editingId)?->image_path),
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
        $this->showForm = true;
    }

    public function updatedImage(): void
    {
        $this->removeImage = false;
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

        $validator = validator(
            ['variant' => $this->variant, 'image' => $this->image],
            $this->rules($product),
            $this->messages($product),
        );

        if ($validator->fails()) {
            $this->setErrorBag($validator->errors());
            $this->focusFirstInvalid(array_keys($validator->errors()->messages()));

            return;
        }

        try {
            $saved = app(SaveItemVariantAction::class)->handle($product, VariantData::fromArray($this->variant), $existing);
        } catch (InvalidArgumentException $e) {
            $this->addError(match ($e->getCode()) {
                SaveItemVariantAction::FIELD_SKU => 'variant.sku',
                SaveItemVariantAction::FIELD_PRICE => 'variant.price_rupees',
                default => $product->isVariable() ? 'variant.options' : 'variant.label',
            }, $e->getMessage());

            return;
        }

        if ($product->isVariable()) {
            app(SaveVariantImageAction::class)->handle($saved, $this->image instanceof UploadedFile ? $this->image : null, $this->removeImage);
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

    /** @return array<string, mixed> */
    private function rules(Item $product): array
    {
        $rules = [
            'variant.compare_at_rupees' => ['nullable', 'numeric', 'min:0', 'max:'.self::MAX_RUPEES],
            'variant.price_rupees' => ['required', 'numeric', 'min:0', 'max:'.self::MAX_RUPEES],
            'variant.is_in_stock' => ['boolean'],
            // A food portion is available or not: no stock count, no SKU (decision #51).
            ...($product->businessType() === BusinessType::Food ? [
                'variant.stock_qty' => ['prohibited'],
                'variant.sku' => ['prohibited'],
            ] : [
                'variant.stock_qty' => ['required', 'integer', 'min:0', 'max:1000000'],
                'variant.sku' => ['nullable', 'string', 'max:60'],
            ]),
        ];

        if (! $product->isVariable()) {
            return [...$rules, 'variant.label' => ['required', 'string', 'max:40']];
        }

        foreach ($this->variationAttributes($product) as $attribute) {
            $rules["variant.options.{$attribute->id}"] = ['required', 'in:'.$attribute->options->pluck('id')->implode(',')];
        }

        return [...$rules, 'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:2048']];
    }

    /** @return array<string, string> */
    private function messages(Item $product): array
    {
        $messages = [
            'variant.label.required' => 'Enter the size or pack, such as 500 g or Pack of 6.',
            'variant.label.max' => 'Keep the option name under 40 characters.',
            'variant.compare_at_rupees.numeric' => 'The original price must be a number.',
            'variant.price_rupees.required' => 'Enter the selling price of this variation.',
            'variant.price_rupees.numeric' => 'The price must be a number, such as 249 or 249.50.',
            'variant.price_rupees.min' => 'A price cannot be negative.',
            'variant.stock_qty.required' => 'Enter how many of this variation you have. Enter 0 if none.',
            'variant.stock_qty.integer' => 'The stock quantity must be a whole number.',
            'variant.stock_qty.min' => 'The stock quantity cannot be negative.',
            'variant.sku.max' => 'Keep the SKU under 60 characters.',
            'variant.sku.prohibited' => 'A food portion has no SKU.',
            'variant.stock_qty.prohibited' => 'A food portion has no stock count.',
            'image.mimes' => 'The variation image must be a JPG, PNG or WEBP image.',
            'image.mimetypes' => 'The variation image must be a JPG, PNG or WEBP image.',
            'image.max' => 'The variation image must be 2 MB or smaller.',
            'image.file' => 'The variation image must be a JPG, PNG or WEBP image.',
        ];

        foreach ($this->variationAttributes($product) as $attribute) {
            $messages["variant.options.{$attribute->id}.required"] = "Choose the {$attribute->name}.";
            $messages["variant.options.{$attribute->id}.in"] = "Choose one of the listed {$attribute->name} options.";
        }

        return $messages;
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

        if (in_array('image', $failed, true)) {
            $this->dispatch('crud-focus-invalid', field: 'variant-image');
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
        $this->image = null;
        $this->removeImage = false;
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
