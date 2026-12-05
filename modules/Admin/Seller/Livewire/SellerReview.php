<?php

declare(strict_types=1);

namespace Modules\Admin\Seller\Livewire;

use App\Actions\Seller\ApproveSellerAction;
use App\Actions\Seller\RejectSellerAction;
use App\Actions\Seller\SuspendSellerAction;
use App\Actions\Seller\VerifySellerDocumentAction;
use App\Exceptions\StatusTransitionDeniedException;
use App\Models\Seller;
use App\Models\SellerDocument;
use App\Repositories\Contracts\SellerRepositoryContract;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Menu 3 — the KYC viewer and the approve / reject / suspend decisions.
 * Every decision delegates to app/Actions/Seller; this screen only collects input.
 */
#[Layout('cuba.layouts.master')]
class SellerReview extends Component
{
    public int $sellerId;

    public string $reason = '';

    /** Which decision the reason box belongs to: reject or suspend. */
    public ?string $pendingDecision = null;

    public function mount(int $id): void
    {
        $this->sellerId = $id;

        abort_if($this->seller() === null, 404);
    }

    public function render(): View
    {
        return view('admin::seller.review', [
            'seller' => $this->seller(),
        ]);
    }

    public function approve(): void
    {
        $seller = $this->seller();

        try {
            app(ApproveSellerAction::class)->handle($seller, auth()->user());
            session()->flash('success', "\"{$seller->store_name}\" is approved and can now trade.");
        } catch (StatusTransitionDeniedException $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function askFor(string $decision): void
    {
        $this->pendingDecision = in_array($decision, ['reject', 'suspend'], true) ? $decision : null;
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
                'reason.required' => 'Enter the reason. The seller is told exactly this.',
                'reason.min' => 'Give at least 10 characters, so the reason is actually useful.',
            ],
        );

        $seller = $this->seller();

        try {
            if ($this->pendingDecision === 'reject') {
                app(RejectSellerAction::class)->handle($seller, $this->reason, auth()->user());
                session()->flash('success', "\"{$seller->store_name}\" was rejected.");
            } elseif ($this->pendingDecision === 'suspend') {
                app(SuspendSellerAction::class)->handle($seller, $this->reason, auth()->user());
                session()->flash('success', "\"{$seller->store_name}\" was suspended and closed.");
            }
        } catch (StatusTransitionDeniedException $e) {
            session()->flash('error', $e->getMessage());
        }

        $this->cancelDecision();
    }

    public function toggleDocument(int $documentId): void
    {
        // Scoped to this seller, so a document id from elsewhere cannot be touched.
        $document = SellerDocument::query()
            ->where('seller_id', $this->sellerId)
            ->find($documentId);

        if ($document === null) {
            session()->flash('error', 'That document is not on this seller.');

            return;
        }

        app(VerifySellerDocumentAction::class)->handle($document, ! $document->isVerified());
    }

    private function seller(): ?Seller
    {
        return app(SellerRepositoryContract::class)->findForReview($this->sellerId);
    }
}
