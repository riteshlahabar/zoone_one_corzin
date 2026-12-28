<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire\Concerns;

use App\Actions\Catalog\Approval\Data\ProductParts;
use App\Actions\Catalog\Approval\SaveApprovedProductAction;
use App\Actions\Catalog\Data\ItemData;
use App\Actions\Catalog\PublishOwnItemAction;
use App\Actions\Catalog\SyncItemVariantsAction;
use App\Actions\Catalog\UpsertItemAction;
use App\Enums\ItemKind;
use App\Enums\ItemStatus;
use App\Models\Item;
use App\Repositories\Contracts\ProductApprovalRepositoryContract;
use App\Support\ItemSlug;

/**
 * What Save does on the item form. A product customers do not see yet is
 * written and sent to ZooneOne for approval. An approved one goes through
 * SaveApprovedProductAction: price and stock change at once, the rest waits.
 */
trait SavesOwnProduct
{
    protected function persist(): ?string
    {
        $sellerId = (int) $this->store()->id;
        // Held until the save is done, so a decision of ZooneOne's comes before or after it.
        $item = $this->itemId === null ? null : app(ProductApprovalRepositoryContract::class)->lock($this->itemId, $sellerId);

        // An edit of a row that stopped being ours between load and save.
        if ($this->itemId !== null && ($item === null || $item->parent_item_id !== null)) {
            session()->flash('error', "That {$this->words()->noun} is no longer {$this->words()->inCatalog}.");

            return route('seller.item.index');
        }

        foreach (['form.product_type' => $this->typeChangeProblem($item), 'form.category_id' => $this->subcategoryChangeProblem($item)] as $field => $problem) {
            if ($problem !== null) {
                $this->addError($field, $problem);
                $this->focusFirstInvalid();

                return null;
            }
        }

        $data = $this->itemData($item, $sellerId);
        $saved = $item?->isApprovedProduct() ? $this->saveApproved($item, $data) : $this->saveUnapproved($item, $data);

        // Saved anyway: selling below cost is the seller's call, not an error.
        if ($saved->sellsBelowCost()) {
            session()->flash('warning', 'The purchase price of "'.$saved->name.'" is higher than its selling price.');
        }

        return $this->backToList();
    }

    private function saveApproved(Item $item, ItemData $data): Item
    {
        $result = app(SaveApprovedProductAction::class)->handle($item, $data, new ProductParts(
            attributes: $this->attrs,
            removeStale: $this->removeStaleAttributes,
            photos: $this->orderedPhotos(),
        ));

        session()->flash('success', $result->message((string) $item->name));

        return $item->refresh();
    }

    private function saveUnapproved(?Item $item, ItemData $data): Item
    {
        $before = $item?->status;
        $upserted = app(UpsertItemAction::class)->handle($data, $item);
        $this->persistAttributes($upserted);
        $this->persistNewVariants($upserted);
        $saved = app(PublishOwnItemAction::class)->handle($upserted->refresh(), auth()->user());
        // Variations follow the product's name, subcategory and status.
        app(SyncItemVariantsAction::class)->handle($saved);
        $this->persistPhotos($saved);

        session()->flash('success', match (true) {
            $saved->status !== ItemStatus::PendingReview => '"'.$saved->name.'" saved as a draft.'
                .($saved->isVariable() ? ' Open it, add a variation in its Variations card, then save again to send it for approval.' : ''),
            $before === ItemStatus::PendingReview => '"'.$saved->name.'" saved. It is still waiting for ZooneOne to approve it.',
            default => 'Sent to ZooneOne for approval. Customers see "'.$saved->name.'" once it is approved.',
        });

        return $saved;
    }

    private function itemData(?Item $item, int $sellerId): ItemData
    {
        return ItemData::fromArray([
            ...$this->form,
            // A Variable product's own price, stock and SKU are not entered:
            // SyncItemVariantsAction keeps them from its variations.
            ...($this->variableForm() ? ['price_rupees' => '0', 'sku' => '', 'stock_qty' => '0', 'compare_at_rupees' => ''] : []),
            ...$this->unitInput($item),
            // Each form writes only its own fields (decision #58): food has no
            // SKU or stock count, and only food has a preparation time.
            ...($this->foodForm()
                ? ['sku' => '', ...($this->variableForm() ? [] : ['stock_qty' => ''])]
                : ['prep_minutes' => '']),
            // No subcategory chosen: the store's main category.
            'category_id' => $this->chosenCategoryId(),
            // Always the signed-in store. The form carries no field for this.
            'seller_id' => $sellerId,
            // This screen only ever writes products; UpsertItemAction refuses
            // one for a store that does not sell them.
            'kind' => ItemKind::Product,
            // Not a form field: kept on edit so the item's URL never moves,
            // and made from the name on create.
            'slug' => $item?->slug ?? app(ItemSlug::class)->free((string) $this->form['name'], $sellerId),
        ]);
    }

    /** Type changes never delete variations silently (point 50, decision 12). */
    private function typeChangeProblem(?Item $item): ?string
    {
        $shown = $item === null ? null : $this->asProposed($item);

        if ($shown === null || $shown->product_type->value === ($this->form['product_type'] ?? '')) {
            return null;
        }

        $count = $this->variationCount($item);

        if ($count === 0) {
            return null;
        }

        return $shown->isVariable()
            ? "Remove its {$count} variations first, in the Variations card below, to make it a simple product."
            : "Remove its {$count} older sizes or packs first, in the card below, to make it a variable product.";
    }

    /** A Variable product's variations are built on its subcategory's attributes. */
    private function subcategoryChangeProblem(?Item $item): ?string
    {
        $shown = $item === null ? null : $this->asProposed($item);

        if ($shown === null || ! $shown->isVariable() || (int) $shown->category_id === $this->chosenCategoryId()) {
            return null;
        }

        return $this->variationCount($item) > 0
            ? 'Its variations use the options of its current subcategory. Remove them first to move it to another subcategory.'
            : null;
    }
}
