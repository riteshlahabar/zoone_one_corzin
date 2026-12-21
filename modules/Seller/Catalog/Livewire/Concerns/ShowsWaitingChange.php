<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire\Concerns;

use App\Actions\Catalog\Approval\CancelItemChangeAction;
use App\Models\Item;
use App\Support\Approval\ChangeComparison;
use App\Support\Approval\ProposedChange;
use App\Support\Approval\ProposedProduct;
use Livewire\Attributes\On;

/**
 * The item form of an approved product whose change waits for ZooneOne, or
 * was refused: the form opens with the seller's own proposed values, says so,
 * and can take the change back.
 */
trait ShowsWaitingChange
{
    /** @return array{item: Item, changed: list<string>}|null for the notice; null on the Add screen */
    public function approvalState(): ?array
    {
        $item = $this->editedItem();
        $change = $item === null ? null : $this->proposalFor($item);

        return $item === null ? null
            : ['item' => $item, 'changed' => $change === null ? [] : app(ChangeComparison::class)->labels($item, $change)];
    }

    /** The product goes back to what customers see; nothing they see changes. */
    public function cancelChange(): void
    {
        if ($this->itemId === null) {
            return;
        }

        app(CancelItemChangeAction::class)->handle($this->itemId, (int) $this->store()->id)
            ? session()->flash('success', "Your changes were withdrawn. The {$this->words()->product} is as customers see it.")
            : session()->flash('error', "There is no change to withdraw any more. This is how the {$this->words()->product} stands now.");

        $this->redirectRoute('seller.item.edit', ['id' => $this->itemId], navigate: true);
    }

    /** The Variations card saved something: the notice above is read again. */
    #[On('item-change-saved')]
    public function readChangeAgain(): void
    {
        //
    }

    private function proposalFor(Item $item): ?ProposedChange
    {
        return $item->isApprovedProduct() ? $item->changeRequest?->change() : null;
    }

    private function asProposed(Item $item): Item
    {
        return ProposedProduct::of($item, $this->proposalFor($item));
    }

    /** Saved variations, and new ones waiting for approval. */
    private function variationCount(Item $item): int
    {
        return $item->variants()->count() + count($this->proposalFor($item)?->newVariants ?? []);
    }
}
