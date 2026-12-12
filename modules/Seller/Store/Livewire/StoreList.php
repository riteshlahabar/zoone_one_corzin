<?php

declare(strict_types=1);

namespace Modules\Seller\Store\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Modules\Seller\Account\AccountKycStatus;

/**
 * Store Management → All Stores (requirements 4, 7): every store of the
 * signed-in account with its business type, categories, listings, commission
 * (read-only), status and publish status, and View / Edit / Manage Listings /
 * Publish actions. Add Store stays disabled until the common KYC is approved,
 * with the message and the KYC button for the current state.
 */
#[Layout('cuba.layouts.master')]
final class StoreList extends Component
{
    use Concerns\ManagesOwnStores;

    public function render(): View
    {
        $account = $this->sellerAccount();
        $kyc = app(AccountKycStatus::class);
        $state = $kyc->of($account);
        $stores = $account->stores()->with(['category.parent', 'extraCategories'])->get();
        $ledger = app(\App\Repositories\Contracts\SellerLedgerRepositoryContract::class);
        // Requirement 9.5: each store keeps its own wallet; the total is read-only.
        $balances = $stores->mapWithKeys(fn ($s) => [(int) $s->id => $ledger->balance((int) $s->id)]);

        return view('seller-store::stores.list', [
            'rows' => $stores->map(fn ($store) => ['store' => $store, 'balance' => $balances[(int) $store->id], ...$this->storeFacts($store)]),
            'walletTotal' => \App\Support\Money::fromPaise((int) $balances->sum(fn ($m) => $m->toPaise())),
            'mayCreate' => $state === AccountKycStatus::APPROVED,
            'state' => $state,
            'message' => $kyc->message($state),
            'action' => $kyc->action($state),
        ])->layoutData([
            'pageTitle' => 'All stores',
            'breadcrumbs' => [['label' => 'Store Management'], ['label' => 'All stores']],
        ]);
    }
}
