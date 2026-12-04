<?php

declare(strict_types=1);

namespace Modules\Seller\Auth\Livewire;

use App\Models\Seller;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Where a store that may not trade yet is sent. Read-only: it reports the
 * decision, the reason an admin gave and which KYC documents are still
 * unverified, so a seller knows what is holding approval up.
 */
#[Layout('cuba.layouts.master')]
final class ApprovalStatus extends Component
{
    /** An approved store has no business here. */
    public function mount(): mixed
    {
        return $this->seller()?->status->canTrade() === true
            ? $this->redirectRoute('seller.dashboard', navigate: true)
            : null;
    }

    public function render(): View
    {
        $seller = $this->seller();

        return view('seller-auth::approval-status', [
            'seller' => $seller,
            'documents' => $seller?->documents()->latest()->get() ?? collect(),
        ])->layoutData([
            'pageTitle' => 'Approval status',
            'breadcrumbs' => [['label' => 'Account'], ['label' => 'Approval status']],
        ]);
    }

    /** The signed-in account's own store, never one named in the URL. */
    private function seller(): ?Seller
    {
        return Auth::user()?->seller;
    }
}
