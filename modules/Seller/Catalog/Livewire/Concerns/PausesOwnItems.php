<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire\Concerns;

use App\Actions\Catalog\PauseOwnItemAction;
use App\Exceptions\PauseRefusedException;
use App\Models\Item;
use Modules\Seller\Catalog\Livewire\OwnCatalogTable;

/**
 * The Active / Paused switch on a row of the seller's item list. The row is
 * loaded through ownItem(), so an id from another store is refused here, and
 * the page's route area (Products) decides which staff may press it.
 *
 * @mixin OwnCatalogTable
 */
trait PausesOwnItems
{
    public function togglePause(int $id): void
    {
        $item = $this->ownItem($id);

        if ($item === null) {
            session()->flash('error', "That {$this->words()->noun} is not {$this->words()->inCatalog}.");

            return;
        }

        try {
            $updated = app(PauseOwnItemAction::class)->handle($item, ! $item->is_paused);
        } catch (PauseRefusedException $refused) {
            session()->flash('error', $refused->getMessage());

            return;
        }

        session()->flash('success', $this->pauseMessage($updated));
    }

    private function pauseMessage(Item $item): string
    {
        return match (true) {
            $item->is_paused => "\"{$item->name}\" is paused. Customers cannot see or buy it until you switch it back on.",
            $item->status->canSell() => "\"{$item->name}\" is active again.",
            default => "\"{$item->name}\" is switched back on. Customers see it once ZooneOne approves it.",
        };
    }
}
