<?php

declare(strict_types=1);

namespace Modules\Seller\Store\Livewire;

use App\Models\Seller;
use App\Models\SellerAccount;
use App\Repositories\Contracts\SellerLedgerRepositoryContract;
use App\Support\Money;
use App\Support\SellerPanelAccess;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Modules\Seller\Access\PanelGate;
use Modules\Seller\Account\AccountKycStatus;
use Modules\Seller\Shell\CurrentStore;
use Modules\Seller\Shell\PanelPopups;

/**
 * Store Management → All Stores (requirements 4, 7): every store of the
 * signed-in account with its business type, categories, listings, commission
 * (read-only), status and publish status, and View / Edit / Publish
 * actions. A card per store above the table picks the store the panel works
 * on. Add Store stays disabled until the common KYC is approved,
 * with the message and the KYC button for the current state.
 */
#[Layout('cuba.layouts.master')]
final class StoreList extends Component
{
    use Concerns\ManagesOwnStores;

    /**
     * Make one of the account's own stores the panel's current store. The page
     * loads again, because the sidebar and header outside this component follow
     * the current store.
     */
    public function selectStore(int $id): void
    {
        $store = $this->ownStore($id);
        $blocked = $this->blockedReason($store, $this->accountBlockedReason($this->sellerAccount()));

        if ($blocked !== null) {
            session()->flash('warning', "\"{$store->store_name}\" cannot be managed right now: {$blocked}.");
        } else {
            app(CurrentStore::class)->select((int) $store->id);
            session()->flash('success', "\"{$store->store_name}\" is selected.");
        }

        $this->redirectRoute('seller.stores.index', navigate: false);
    }

    public function render(): View
    {
        if (app(PanelGate::class)->isStaff()) {
            return $this->staffView();
        }

        $account = $this->sellerAccount();
        $kyc = app(AccountKycStatus::class);
        $state = $kyc->of($account);
        $stores = $account->stores()->with(['category.parent', 'extraCategories'])->get();
        $ledger = app(SellerLedgerRepositoryContract::class);
        // Requirement 9.5: each store keeps its own wallet; the total is read-only.
        $balances = $stores->mapWithKeys(fn ($s) => [(int) $s->id => $ledger->balance((int) $s->id)]);

        $accountBlocked = $this->accountBlockedReason($account);

        return view('seller-store::stores.list', [
            ...$this->openStoreFacts(),
            'rows' => $stores->map(fn ($store) => ['store' => $store, 'blocked' => $this->blockedReason($store, $accountBlocked), 'balance' => $balances[(int) $store->id], ...$this->storeFacts($store)]),
            'walletTotal' => Money::fromPaise((int) $balances->sum(fn ($m) => $m->toPaise())),
            'mayCreate' => $state === AccountKycStatus::APPROVED,
            'state' => $state,
            'message' => $kyc->message($state),
            'action' => $kyc->action($state),
        ])->layoutData([
            'pageTitle' => 'All stores',
            'breadcrumbs' => [['label' => 'Store Management'], ['label' => 'All stores']],
        ]);
    }

    /** A staff user gets the switcher alone: no wallet, commission, KYC message, Add Store or Publish. */
    private function staffView(): View
    {
        $accountBlocked = $this->accountBlockedReason($this->sellerAccount()) === null ? null : 'Not open right now';

        return view('seller-store::stores.staff-list', [
            ...$this->openStoreFacts(),
            'rows' => (app(CurrentStore::class)->stores()?->orderBy('id')->get() ?? collect())
                ->map(fn (Seller $store): array => ['store' => $store, 'blocked' => $this->blockedReason($store, $accountBlocked)]),
        ])->layoutData([
            'pageTitle' => 'Your shops',
            'breadcrumbs' => [['label' => 'Your shops']],
        ]);
    }

    /** @return array{currentId: int, offerFor: ?int} The open store, and whether its "Add your first offer" popup opens here. */
    private function openStoreFacts(): array
    {
        $open = app(CurrentStore::class)->withVertical();

        return ['currentId' => (int) $open?->id, 'offerFor' => app(PanelPopups::class)->due($open)['offerFor']];
    }

    /** Why the store's screens are shut (the rule of SellerPanelAccess::allowsStore), or null when they are open. */
    private function blockedReason(Seller $store, ?string $accountBlocked): ?string
    {
        return $store->status->canTrade() ? $accountBlocked : $store->status->label();
    }

    /** The account's half of that rule, asked once for all its stores. */
    private function accountBlockedReason(SellerAccount $account): ?string
    {
        return match (true) {
            app(SellerPanelAccess::class)->allowsAccount($account) => null,
            $account->isApproved() => 'KYC not verified',
            default => 'Account '.mb_strtolower($account->status->label()),
        };
    }
}
