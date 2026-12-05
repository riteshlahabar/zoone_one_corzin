<?php

declare(strict_types=1);

namespace Modules\Admin\Catalog\Livewire;

use App\Actions\Catalog\BlockItemStockAction;
use App\Actions\Catalog\PublishItemAction;
use App\Actions\Catalog\RejectItemAction;
use App\Exceptions\ItemTransitionDeniedException;
use App\Models\Item;
use App\Repositories\Contracts\ItemRepositoryContract;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Menu 5 — one catalog row and the decisions on it: publish, reject with a
 * reason, and admin's withdrawal from sale.
 *
 * Every decision delegates to app/Actions/Catalog; this screen only collects
 * input and reports the outcome. Withdrawal is deliberately not a status change
 * — a withdrawn item stays published and simply does not sell.
 */
#[Layout('cuba.layouts.master')]
class ItemModeration extends Component
{
    public int $itemId;

    public string $reason = '';

    public bool $askingReason = false;

    public function mount(int $id): void
    {
        $this->itemId = $id;

        abort_if($this->item() === null, 404);
    }

    public function render(): View
    {
        return view('admin::catalog.moderate', [
            'item' => $this->item(),
        ]);
    }

    public function publish(): void
    {
        $item = $this->item();

        try {
            app(PublishItemAction::class)->handle($item, auth()->user());
            session()->flash('success', "\"{$item->name}\" is published.");
        } catch (ItemTransitionDeniedException $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function askForReason(): void
    {
        $this->askingReason = true;
        $this->reason = '';
        $this->resetValidation();
    }

    public function cancelReason(): void
    {
        $this->askingReason = false;
        $this->reason = '';
        $this->resetValidation();
    }

    public function reject(): void
    {
        $this->validate(
            ['reason' => ['required', 'string', 'min:10', 'max:1000']],
            [
                'reason.required' => 'Enter the reason. The seller is told exactly this.',
                'reason.min' => 'Give at least 10 characters, so the reason is actually useful.',
                'reason.max' => 'Keep the reason under 1000 characters.',
            ],
        );

        $item = $this->item();

        try {
            app(RejectItemAction::class)->handle($item, $this->reason, auth()->user());
            session()->flash('success', "\"{$item->name}\" was rejected.");
        } catch (ItemTransitionDeniedException $e) {
            session()->flash('error', $e->getMessage());
        }

        $this->cancelReason();
    }

    /** Admin's force out-of-stock, and its release. The seller's own flag is untouched. */
    public function toggleWithdrawn(): void
    {
        $item = $this->item();
        $blocked = ! $item->is_stock_blocked;

        app(BlockItemStockAction::class)->handle($item, $blocked);

        session()->flash(
            'success',
            $blocked
                ? "\"{$item->name}\" is withdrawn from sale."
                : "\"{$item->name}\" is back on sale, if the seller has it in stock.",
        );
    }

    private function item(): ?Item
    {
        return app(ItemRepositoryContract::class)->findForModeration($this->itemId);
    }
}
