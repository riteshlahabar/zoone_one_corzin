<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire;

use App\Actions\Catalog\Data\VariantData;
use App\Actions\Catalog\DeleteItemVariantAction;
use App\Actions\Catalog\SaveItemVariantAction;
use App\Exceptions\DeleteBlockedException;
use App\Models\Item;
use App\Repositories\Contracts\ItemRepositoryContract;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Modules\Seller\Shell\CurrentStore;

/**
 * The Variants card under a product's edit form: other sizes or packs of the
 * same product (500 g, 2 kg …), each with its own price, SKU and stock.
 *
 * Every id that arrives from the browser is re-scoped to the signed-in store
 * through findForSeller() and then to this product, so neither another
 * store's product nor another product's variant can be reached.
 */
final class ItemVariants extends Component
{
    private const FIELDS = ['label', 'price_rupees', 'stock_qty', 'sku'];

    public int $itemId;

    public bool $showForm = false;

    public ?int $editingId = null;

    /** @var array{type: string, text: string}|null Inline message; a flash would wait for a reload. */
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
        return view('seller-catalog::variants', [
            'product' => $this->productOrFail(),
            'variants' => $this->productOrFail()->variants()->get(),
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

        $this->editingId = (int) $variant->id;
        $this->variant = [
            'label' => $variant->unit_label,
            'price_rupees' => $variant->price()->toRupees(),
            'sku' => $variant->sku ?? '',
            'stock_qty' => (string) ($variant->stock_qty ?? 0),
            'is_in_stock' => (bool) $variant->is_in_stock,
        ];
        $this->resetValidation();
        $this->showForm = true;
    }

    public function cancel(): void
    {
        $this->resetVariant();
    }

    public function save(): void
    {
        $existing = $this->editingId === null ? null : $this->ownVariant($this->editingId);

        $validator = validator(['variant' => $this->variant], $this->rules(), $this->messages());

        if ($validator->fails()) {
            $this->setErrorBag($validator->errors());
            $this->focusFirstInvalid(array_keys($validator->errors()->messages()));

            return;
        }

        $saved = app(SaveItemVariantAction::class)->handle(
            $this->productOrFail(),
            VariantData::fromArray($this->variant),
            $existing,
        );

        $this->notice('success', 'Option "'.$saved->unit_label.'" saved.');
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
            $this->notice('success', 'Option "'.$variant->unit_label.'" removed.');
        } catch (DeleteBlockedException) {
            $this->notice('danger', 'Option "'.$variant->unit_label.'" has been ordered, so it stays in your order history. Switch it out of stock instead.');
        }
    }

    /** @return array<string, list<string>> */
    private function rules(): array
    {
        return [
            'variant.label' => ['required', 'string', 'max:40'],
            'variant.price_rupees' => ['required', 'numeric', 'min:0', 'max:42949672'],
            'variant.stock_qty' => ['required', 'integer', 'min:0', 'max:1000000'],
            'variant.sku' => ['nullable', 'string', 'max:60'],
            'variant.is_in_stock' => ['boolean'],
        ];
    }

    /** @return array<string, string> */
    private function messages(): array
    {
        return [
            'variant.label.required' => 'Enter the size or pack, such as 500 g or Pack of 6.',
            'variant.label.max' => 'Keep the option name under 40 characters.',
            'variant.price_rupees.required' => 'Enter the price of this option in rupees.',
            'variant.price_rupees.numeric' => 'The price must be a number, such as 249 or 249.50.',
            'variant.price_rupees.min' => 'A price cannot be negative.',
            'variant.stock_qty.required' => 'Enter how many of this option you have. Enter 0 if none.',
            'variant.stock_qty.integer' => 'The stock quantity must be a whole number.',
            'variant.stock_qty.min' => 'The stock quantity cannot be negative.',
            'variant.sku.max' => 'Keep the SKU under 60 characters.',
        ];
    }

    /** @param  list<string>  $failed */
    private function focusFirstInvalid(array $failed): void
    {
        foreach (self::FIELDS as $field) {
            if (in_array("variant.{$field}", $failed, true)) {
                $this->dispatch('crud-focus-invalid', field: "variant-{$field}");

                return;
            }
        }
    }

    private function notice(string $type, string $text): void
    {
        $this->flash = ['type' => $type, 'text' => $text];
    }

    private function resetVariant(): void
    {
        $this->variant = ['label' => '', 'price_rupees' => '', 'sku' => '', 'stock_qty' => '', 'is_in_stock' => true];
        $this->editingId = null;
        $this->showForm = false;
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
