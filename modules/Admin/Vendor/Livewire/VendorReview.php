<?php

declare(strict_types=1);

namespace Modules\Admin\Vendor\Livewire;

use App\Actions\Seller\DecideSellerAccountAction;
use App\Actions\Seller\StoreFssaiAction;
use App\Exceptions\KycIncompleteException;
use App\Exceptions\StatusTransitionDeniedException;
use App\Models\Seller;
use App\Models\SellerAccount;
use App\Models\SellerDocument;
use App\Repositories\Contracts\SellerAccountEventRepositoryContract;
use App\Support\KycRequirement;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Modules\Admin\Seller\Livewire\Concerns\ReviewsKycDocuments;

/**
 * Vendor Management → one vendor (point 64; multiple stores): the seller
 * account's details, its common KYC documents with verify / reject, the
 * account decision (approve, reject, suspend, reactivate — with a reason the
 * vendor sees), every store it runs with type, categories, status and
 * publish state, and the account history.
 */
#[Layout('cuba.layouts.master')]
class VendorReview extends Component
{
    use ReviewsKycDocuments;

    private const REASONED = ['reject', 'suspend', 'reactivate'];

    public int $accountId;

    public string $reason = '';

    public ?string $pendingDecision = null;

    public function mount(int $id): void
    {
        abort_if(SellerAccount::query()->find($id) === null, 404);
        $this->accountId = $id;

        $decide = (string) request()->query('decide', '');
        if (in_array($decide, self::REASONED, true)) {
            $this->askFor($decide);
        }
    }

    protected function kycAccountId(): int
    {
        return $this->accountId;
    }

    public function render(): View
    {
        $account = $this->account();

        return view('admin::vendor.review', [
            'account' => $account,
            'seller' => $account->stores->first() ?? new Seller,
            'kycAccountId' => $account->id,
            'kycUnmet' => app(KycRequirement::class)->unmet($account),
            'kycCards' => $this->kycCards($account),
            'viewing' => $this->viewingDocumentId === null ? null : $account->documents->firstWhere('id', $this->viewingDocumentId),
            'history' => app(SellerAccountEventRepositoryContract::class)->accountHistoryQuery($account->id)->latest('id')->limit(15)->get(),
        ])->layoutData([
            'pageTitle' => $account->owner->name,
            'breadcrumbs' => [['label' => 'Vendor Management'], ['label' => 'All Vendors', 'route' => 'admin.vendor.index'], ['label' => $account->owner->name]],
        ]);
    }

    public ?int $fssaiRejectId = null;

    public string $fssaiReason = '';

    /** Requirement 5.7: admin verifies a food store's FSSAI document. */
    public function verifyFssai(int $documentId): void
    {
        $doc = $this->fssaiDocument($documentId);
        app(StoreFssaiAction::class)->verify($doc, auth()->user());
        session()->flash('success', 'FSSAI document verified.');
        $this->redirectRoute('admin.vendor.review', ['id' => $this->accountId], navigate: true);
    }

    public function rejectFssai(): void
    {
        $this->validate(['fssaiReason' => ['required', 'string', 'min:5', 'max:500']], ['fssaiReason.*' => 'Give a reason of 5 to 500 characters.']);
        app(StoreFssaiAction::class)->reject($this->fssaiDocument((int) $this->fssaiRejectId), $this->fssaiReason, auth()->user());
        $this->reset('fssaiRejectId', 'fssaiReason');
        session()->flash('success', 'FSSAI document rejected; the seller sees the reason.');
        $this->redirectRoute('admin.vendor.review', ['id' => $this->accountId], navigate: true);
    }

    private function fssaiDocument(int $documentId): SellerDocument
    {
        return SellerDocument::query()->whereNotNull('seller_id')
            ->where('seller_account_id', $this->accountId)->findOrFail($documentId);
    }

    public function approve(): void
    {
        try {
            app(DecideSellerAccountAction::class)->approve($this->account(), auth()->user());
            session()->flash('success', 'The vendor is approved and can add stores.');
        } catch (KycIncompleteException|StatusTransitionDeniedException $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function askFor(string $decision): void
    {
        $this->pendingDecision = in_array($decision, self::REASONED, true) ? $decision : null;
        $this->reason = '';
        $this->resetValidation();
    }

    public function cancelDecision(): void
    {
        $this->pendingDecision = null;
        $this->reason = '';
        $this->resetValidation();
    }

    public function confirmDecision(): void
    {
        $this->validate(
            ['reason' => ['required', 'string', 'min:10', 'max:1000']],
            [
                'reason.required' => 'Enter the reason. The vendor is shown exactly this text.',
                'reason.min' => 'Give at least 10 characters, so the reason is actually useful.',
                'reason.max' => 'Keep the reason under 1000 characters.',
            ],
        );

        $decide = app(DecideSellerAccountAction::class);
        $account = $this->account();

        try {
            match ($this->pendingDecision) {
                'reject' => $decide->reject($account, $this->reason, auth()->user()),
                'suspend' => $decide->suspend($account, $this->reason, auth()->user()),
                'reactivate' => $decide->reactivate($account, $this->reason, auth()->user()),
                default => null,
            };
            session()->flash('success', 'Decision saved. The vendor sees the reason on their account screen.');
        } catch (StatusTransitionDeniedException $e) {
            session()->flash('error', $e->getMessage());
        }

        $this->cancelDecision();
    }

    private function account(): SellerAccount
    {
        return SellerAccount::query()
            ->with(['owner', 'documents', 'stores.category', 'stores.extraCategories', 'stores.fssaiDocument', 'bankAccount', 'statusChangedBy:id,name'])
            ->findOrFail($this->accountId);
    }
}
