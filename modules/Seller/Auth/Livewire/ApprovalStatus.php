<?php

declare(strict_types=1);

namespace Modules\Seller\Auth\Livewire;

use App\Models\Seller;
use App\Support\KycRequirement;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Modules\Seller\Account\KycChecklist;

/**
 * Where a store that may not trade yet is sent. Read-only: it reports the
 * decision, the reason an admin gave and where each compulsory KYC paper
 * stands (missing, awaiting verification, verified), so a seller knows what
 * is holding approval up.
 */
#[Layout('cuba.layouts.master')]
final class ApprovalStatus extends Component
{
    /** An approved store has no business here. */
    public function mount(): mixed
    {
        $seller = $this->seller();

        return $seller !== null && app(KycRequirement::class)->allowsTrading($seller)
            ? $this->redirectRoute('seller.dashboard', navigate: true)
            : null;
    }

    public function render(): View
    {
        $seller = $this->seller();
        // KYC is compulsory, so the page leads with what approval waits on.
        $requirements = $seller === null ? [] : app(KycChecklist::class)->requiredStates($seller);

        return view('seller-auth::approval-status', [
            'seller' => $seller,
            'documents' => $seller?->documents()->latest()->get() ?? collect(),
            'canTrade' => $seller !== null && app(KycRequirement::class)->allowsTrading($seller),
            'requirements' => $requirements,
            'steps' => $seller === null ? [] : app(ApprovalSteps::class)->for($seller, $requirements),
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
