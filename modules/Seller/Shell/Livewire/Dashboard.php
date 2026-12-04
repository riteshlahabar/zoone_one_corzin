<?php

declare(strict_types=1);

namespace Modules\Seller\Shell\Livewire;

use App\Models\Seller;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * The approved store's landing screen. It reports only what the domain can
 * answer today — trading state, window, zone and KYC. Order and earnings
 * figures arrive with those modules rather than as placeholders now.
 */
#[Layout('cuba.layouts.master')]
final class Dashboard extends Component
{
    public function render(): View
    {
        $seller = $this->seller();

        return view('seller-shell::dashboard', [
            'seller' => $seller,
            'isOpenNow' => (bool) $seller?->isOpenNow(),
            'minOrder' => $seller?->minOrder(),
            'pendingKyc' => (bool) $seller?->hasPendingKyc(),
        ])->layoutData([
            'pageTitle' => $seller?->store_name ?? 'Dashboard',
            'breadcrumbs' => [['label' => 'Dashboard']],
        ]);
    }

    /** The signed-in account's own store, never one named in the URL. */
    private function seller(): ?Seller
    {
        return Auth::user()?->seller()->with('superCategory')->first();
    }
}
