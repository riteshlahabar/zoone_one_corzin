<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire\Concerns;

use App\Actions\Catalog\Approval\RemoveOwnVariantAction;
use App\Models\Item;
use App\Support\Approval\ProductContents;
use App\Support\Approval\ProposedChange;
use App\Support\Approval\ProposedProduct;
use App\Support\Money;
use Livewire\Attributes\Locked;

/**
 * The Variations card of an approved product: a changed or new variation
 * waits for ZooneOne, and its form opens with what the seller proposed.
 */
trait EditsWaitingVariants
{
    /** A new variation still waiting for approval, by its key in the change. */
    #[Locked]
    public ?string $editingKey = null;

    public function editWaiting(string $key): void
    {
        $entry = $this->proposal($this->productOrFail())->newVariant($key);

        if ($entry === null) {
            return;
        }

        $this->resetVariant();
        $this->editingKey = $key;
        $this->variant = [
            'label' => $entry['label'],
            'options' => array_map('strval', $entry['options']),
            'compare_at_rupees' => $entry['compare_at_price_paise'] === null ? '' : Money::fromPaise($entry['compare_at_price_paise'])->toRupees(),
            'price_rupees' => Money::fromPaise($entry['price_paise'])->toRupees(),
            'sku' => $entry['sku'] ?? '',
            'stock_qty' => $entry['stock_qty'] === null ? '' : (string) $entry['stock_qty'],
            'is_in_stock' => $entry['is_in_stock'],
        ];
        $this->loadPhotoPaths($entry['photos']);
        $this->showForm = true;
    }

    public function removeWaiting(string $key): void
    {
        app(RemoveOwnVariantAction::class)->waiting($this->itemId, $this->storeId(), $key)
            ? $this->notice('success', 'The new variation was removed. It never reached customers.')
            : $this->notice('danger', 'That variation is not waiting any more.');

        $this->resetVariant();
        $this->dispatch('item-change-saved');
    }

    /** A saved variation as its form shows it: live price and stock, with the proposed options, SKU and photos. */
    private function fillFromSaved(Item $variant): void
    {
        $parts = $this->proposal($this->productOrFail())->variants[(int) $variant->id] ?? [];

        $this->variant = [
            'label' => $parts['label'] ?? $variant->unit_label,
            'options' => array_map('strval', $parts['options'] ?? ProductContents::options($variant)),
            'compare_at_rupees' => $variant->originalPrice()?->toRupees() ?? '',
            'price_rupees' => $variant->price()->toRupees(),
            'sku' => (string) (array_key_exists('sku', $parts) ? $parts['sku'] : $variant->sku),
            'stock_qty' => $variant->stock_qty === null ? '' : (string) $variant->stock_qty,
            'is_in_stock' => (bool) $variant->is_in_stock,
        ];
        $this->loadPhotoPaths($parts['photos'] ?? ProductContents::photos($variant));
    }

    /** Empty for a product not approved yet: its variations are saved as they are. */
    private function proposal(Item $product): ProposedChange
    {
        return ($product->isApprovedProduct() ? $product->changeRequest?->change() : null) ?? new ProposedChange;
    }

    private function asProposed(Item $product): Item
    {
        return ProposedProduct::of($product, $this->proposal($product));
    }
}
