<?php

declare(strict_types=1);

namespace Modules\Admin\Seller\Livewire;

use App\Actions\Catalog\WithdrawListingAction;
use App\Models\Item;
use App\Repositories\Contracts\ItemRepositoryContract;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Vendor Listings → one listing, read-only (point 8 / decision 9). Only a
 * listing of the store in the URL opens; any other id is a 404.
 */
#[Layout('cuba.layouts.master')]
class SellerListingDetail extends Component
{
    #[Locked]
    public int $sellerId;

    #[Locked]
    public int $itemId;

    public function mount(int $id, int $itemId): void
    {
        $this->sellerId = $id;
        $this->itemId = $itemId;
        abort_if($this->item() === null, 404);
    }

    /** Point 69, answer 11: Deactivate / Reactivate with a reason the vendor sees. No editing. */
    public string $reason = '';

    public function withdraw(bool $withdraw): void
    {
        $this->validate(
            ['reason' => ['required', 'string', 'min:10', 'max:500']],
            [
                'reason.required' => 'Enter the reason. The vendor sees exactly this.',
                'reason.min' => 'Give at least 10 characters, so the vendor knows what to fix.',
                'reason.max' => 'Keep the reason under 500 characters.',
            ],
        );

        $item = $this->item();
        abort_if($item === null, 404);

        app(WithdrawListingAction::class)->handle($item, $withdraw, $this->reason, auth()->user());
        $this->reason = '';
        session()->flash('success', $withdraw ? 'Listing deactivated. The vendor sees your reason.' : 'Listing reactivated.');
    }

    public function render(): View
    {
        return view('admin::seller.listing', ['item' => $this->item()]);
    }

    private function item(): ?Item
    {
        $item = app(ItemRepositoryContract::class)->findForAdmin($this->itemId);

        return $item !== null && (int) $item->seller_id === $this->sellerId ? $item : null;
    }
}
