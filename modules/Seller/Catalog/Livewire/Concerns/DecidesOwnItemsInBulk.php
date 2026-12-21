<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire\Concerns;

use App\Actions\Catalog\AdjustItemPricesAction;
use App\Actions\Catalog\SetItemsStockAction;
use App\Livewire\Crud\Config\BulkAction;
use InvalidArgumentException;

/**
 * The seller's bulk catalog decisions: reprice by a percentage, mark a shelf
 * in or out of stock. Publishing is per store (point 9), not per item.
 *
 * The one rule this file exists to hold: **every id is narrowed to the store
 * before any Action sees it.** Ticked ids arrive from the browser, and the
 * bulk Actions take them as given — they were written for the admin panel,
 * where that is safe. Here it is not, so ownedIds() (OwnCatalogTable) stands
 * between the two.
 * See docs/map/crud-kit-bulk.md.
 *
 * Admin's withdrawal (is_stock_blocked) is deliberately not offered: it is the
 * flag a seller must not be able to clear.
 */
trait DecidesOwnItemsInBulk
{
    /** Signed percentage typed into the reprice panel, in rupee terms. */
    public string $pricePercent = '';

    public bool $showPricePanel = false;

    /** @return list<BulkAction> */
    private function availabilityActions(): array
    {
        $words = $this->words();

        return [
            BulkAction::make('in-stock', 'Mark '.$words->available)->icon('check-circle')->variant('success'),
            BulkAction::make('out-of-stock', 'Mark '.$words->unavailable)
                ->icon('slash')->variant('warning')
                ->confirm(
                    'Mark the selected '.str($words->noun)->plural()." {$words->unavailable}?",
                    'They stop selling immediately. You can put them back at any time.',
                    'Mark '.$words->unavailable,
                ),
        ];
    }

    /** @param  list<int>  $ids */
    protected function handleBulkAction(string $key, array $ids): void
    {
        match ($key) {
            'price' => $this->openPricePanel(),
            'in-stock' => $this->setStock($ids, true),
            'out-of-stock' => $this->setStock($ids, false),
            default => null,
        };
    }

    public function closePricePanel(): void
    {
        $this->showPricePanel = false;
        $this->pricePercent = '';
        $this->resetValidation();
    }

    /**
     * A percentage, never one flat price: the ticked rows are different
     * products at different prices, so a single amount across them would be
     * meaningless.
     */
    public function applyBulkPrice(): void
    {
        $this->validate(
            ['pricePercent' => ['required', 'numeric', 'gt:-100', 'lte:100', 'not_in:0']],
            [
                'pricePercent.required' => 'Enter the percentage to change prices by.',
                'pricePercent.numeric' => 'The percentage must be a number, such as -10 or 7.5.',
                'pricePercent.gt' => 'A cut cannot reach or pass -100%.',
                'pricePercent.lte' => 'A rise is capped at 100% in one run.',
                'pricePercent.not_in' => 'A 0% change would reprice nothing.',
            ],
        );

        $ids = $this->ownedIds($this->selectedIds());

        if ($ids === []) {
            session()->flash('error', 'Tick at least one row in your own catalog first.');

            return;
        }

        try {
            $changed = app(AdjustItemPricesAction::class)->handle($ids, (float) $this->pricePercent);
        } catch (InvalidArgumentException $e) {
            // A rule the validator cannot express, shown on the field it concerns.
            $this->addError('pricePercent', $e->getMessage());

            return;
        }

        session()->flash(
            'success',
            $changed === 0
                ? 'No price moved — the change rounded to nothing on every ticked row.'
                : $changed.' '.str($this->words()->noun)->plural($changed).' repriced by '.$this->pricePercent.'%.',
        );

        $this->closePricePanel();
        $this->clearSelection();
    }

    private function openPricePanel(): void
    {
        $this->showPricePanel = true;
        $this->pricePercent = '';
        $this->resetValidation();
    }

    /** @param  list<int>  $ids */
    private function setStock(array $ids, bool $inStock): void
    {
        $changed = app(SetItemsStockAction::class)->handle($this->ownedIds($ids), $inStock);
        $words = $this->words();
        $state = $inStock ? $words->available : $words->unavailable;

        session()->flash(
            $changed > 0 ? 'success' : 'error',
            $changed === 0
                ? 'Those '.str($words->noun)->plural()." were already {$state}."
                : $changed.' '.str($words->noun)->plural($changed)." marked {$state}.",
        );

        $this->clearSelection();
    }
}
