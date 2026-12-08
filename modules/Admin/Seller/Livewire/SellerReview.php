<?php

declare(strict_types=1);

namespace Modules\Admin\Seller\Livewire;

use App\Actions\Seller\ApproveSellerAction;
use App\Actions\Seller\ReactivateSellerAction;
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
 * Menu 3 — the KYC viewer and the approve / reject / suspend / reactivate
 * decisions. Every decision delegates to app/Actions/Seller; this screen only
 * collects input.
 */
#[Layout('cuba.layouts.master')]
class SellerReview extends Component
{
    /** Decisions that need a written reason before they may be confirmed. */
    private const REASONED = ['reject', 'suspend', 'reactivate'];

    public int $sellerId;

    public string $reason = '';

    /** Which decision the reason box belongs to: reject, suspend or reactivate. */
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
                'reason.required' => $this->pendingDecision === 'reactivate'
                    ? 'Record what you verified before reactivating this store.'
                    : 'Enter the reason. The seller is told exactly this.',
                'reason.min' => 'Give at least 10 characters, so the reason is actually useful.',
            ],
        );

        $seller = $this->seller();

        try {
            $this->decide($seller);
        } catch (StatusTransitionDeniedException $e) {
            session()->flash('error', $e->getMessage());
        }

        $this->cancelDecision();
    }

    /** @throws StatusTransitionDeniedException */
    private function decide(Seller $seller): void
    {
        $admin = auth()->user();

        match ($this->pendingDecision) {
            'reject' => $this->flash(
                app(RejectSellerAction::class)->handle($seller, $this->reason, $admin),
                'was rejected.',
            ),
            'suspend' => $this->flash(
                app(SuspendSellerAction::class)->handle($seller, $this->reason, $admin),
                'was suspended and closed.',
            ),
            'reactivate' => $this->flash(
                app(ReactivateSellerAction::class)->handle($seller, $this->reason, $admin),
                'is verified and trading again.',
            ),
            default => null,
        };
    }

    private function flash(Seller $seller, string $outcome): void
    {
        session()->flash('success', "\"{$seller->store_name}\" {$outcome}");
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
