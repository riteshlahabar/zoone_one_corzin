<?php

declare(strict_types=1);

namespace Modules\Admin\Catalog\Livewire\Concerns;

use App\Actions\Catalog\AdjustItemPricesAction;
use App\Actions\Catalog\BlockItemsStockAction;
use InvalidArgumentException;

/**
 * The two bulk decisions on menu 5: reprice by a percentage, and withdraw from
 * or return to sale. Every rule lives in app/Actions/Catalog — this collects the
 * percentage, reports the outcome and nothing else.
 */
trait DecidesItemsInBulk
{
    /** Signed percentage typed into the reprice panel, in rupee terms. */
    public string $pricePercent = '';

    public bool $showPricePanel = false;

    /** @param  list<int>  $ids */
    protected function handleBulkAction(string $key, array $ids): void
    {
        match ($key) {
            'price' => $this->openPricePanel(),
            'withdraw' => $this->setBlocked($ids, true),
            'release' => $this->setBlocked($ids, false),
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
     * A percentage, never one flat price: the ticked rows are different products
     * at different prices, so a single amount across them would be meaningless.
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

        $ids = $this->selectedIds();

        if ($ids === []) {
            session()->flash('error', 'Tick at least one row first.');

            return;
        }

        try {
            $changed = app(AdjustItemPricesAction::class)->handle($ids, (float) $this->pricePercent);
        } catch (InvalidArgumentException $e) {
            // A rule the validator cannot express, shown on the field it concerns.
            $this->addError('pricePercent', $e->getMessage());

            return;
        }

        session()->flash('success', $this->repricedMessage($changed));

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
    private function setBlocked(array $ids, bool $blocked): void
    {
        $changed = app(BlockItemsStockAction::class)->handle($ids, $blocked);

        session()->flash(
            $changed > 0 ? 'success' : 'error',
            match (true) {
                $changed === 0 && $blocked => 'Those items were already withdrawn.',
                $changed === 0 => 'Those items were already on sale.',
                $blocked => $changed.' '.str('item')->plural($changed).' withdrawn from sale.',
                default => $changed.' '.str('item')->plural($changed).' returned to sale.',
            },
        );

        $this->clearSelection();
    }

    private function repricedMessage(int $changed): string
    {
        return $changed === 0
            ? 'No price moved — the change rounded to nothing on every ticked row.'
            : $changed.' '.str('item')->plural($changed).' repriced by '.$this->pricePercent.'%.';
    }
}
