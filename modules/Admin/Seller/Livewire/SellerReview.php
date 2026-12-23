<?php

declare(strict_types=1);

namespace Modules\Admin\Seller\Livewire;

use App\Actions\Seller\ApproveSellerAction;
use App\Actions\Seller\ReactivateSellerAction;
use App\Actions\Seller\RejectSellerAction;
use App\Actions\Seller\SuspendSellerAction;
use App\Exceptions\KycIncompleteException;
use App\Exceptions\StatusTransitionDeniedException;
use App\Models\Seller;
use App\Models\User;
use App\Repositories\Contracts\SellerRepositoryContract;
use App\Support\KycRequirement;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Modules\Admin\Seller\Livewire\Concerns\DecidesPublishRequest;
use Modules\Admin\Seller\Livewire\Concerns\ReviewsKycDocuments;

/**
 * Menu 3 — the KYC viewer and the approve / reject / suspend / reactivate
 * decisions, and approve / reject for a store waiting to be published. Every
 * decision delegates to app/Actions/Seller; this screen only collects input.
 */
#[Layout('cuba.layouts.master')]
class SellerReview extends Component
{
    use DecidesPublishRequest;
    use ReviewsKycDocuments;

    /** Decisions that need a written reason before they may be confirmed. */
    private const REASONED = ['reject', 'suspend', 'reactivate'];

    public int $sellerId;

    public string $reason = '';

    /** Which decision the reason box belongs to: reject, suspend or reactivate. */
    public ?string $pendingDecision = null;

    public function mount(int $id): void
    {
        $this->sellerId = $id;

        $seller = $this->seller();
        abort_if($seller === null, 404);
        $this->openPublishRequest($seller);

        // From the seller list (point 61): open that decision's reason box straight away.
        $decide = (string) request()->query('decide', '');
        if (in_array($decide, self::REASONED, true)) {
            $this->askFor($decide);
        }
    }

    public function render(): View
    {
        $seller = $this->seller();
        $commission = app(SellerRepositoryContract::class)->commissionWithSource($seller);

        return view('admin::seller.review', [
            'seller' => $seller,
            'commissionSource' => $commission['slab'] === null ? 'Not set' : $commission['source'],
            'kycUnmet' => app(KycRequirement::class)->unmet($seller),
            'kycCards' => $this->kycCards($seller),
        ]);
    }

    protected function kycAccountId(): int
    {
        return (int) Seller::query()->whereKey($this->sellerId)->value('seller_account_id');
    }

    public function approve(): void
    {
        $seller = $this->seller();

        try {
            $approved = app(ApproveSellerAction::class)->handle($seller, auth()->user());
            $this->flash($approved, 'is approved'.$this->tradingNote($approved));
        } catch (StatusTransitionDeniedException|KycIncompleteException $e) {
            session()->flash('error', $e->getMessage());
        }

        $this->reloadScreen();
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
        $this->reloadScreen();
    }

    /**
     * Reloads this screen over wire:navigate after a decision. The flash
     * banner and the sidebar's pending-sellers badge belong to the layout,
     * which a Livewire update does not redraw, so without this the admin sees
     * neither the outcome nor the new count until a full page load.
     */
    private function reloadScreen(): void
    {
        $this->redirectRoute('admin.seller.review', ['id' => $this->sellerId], navigate: true);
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
                'was suspended. Customers cannot see it or order from it until it is approved again.',
            ),
            'reactivate' => $this->reactivate($seller, $admin),
            default => null,
        };
    }

    /** @throws StatusTransitionDeniedException */
    private function reactivate(Seller $seller, User $admin): void
    {
        $seller = app(ReactivateSellerAction::class)->handle($seller, $this->reason, $admin);

        $this->flash($seller, 'is verified and active again'.$this->tradingNote($seller));
    }

    /** What still keeps customers from ordering, so "approved" is never read as "open". */
    private function tradingNote(Seller $seller): string
    {
        return match (true) {
            ! $seller->is_published => '. Customers cannot see it until it is published.',
            ! $seller->is_open => ', but the store is switched off. Customers see "Closed now" until the seller switches it on from the dashboard.',
            app(SellerRepositoryContract::class)->findPubliclyListed((int) $seller->id) === null => ', but customers cannot see it yet. Check its vendor account and its subscription.',
            default => ' and can now trade.',
        };
    }

    private function flash(Seller $seller, string $outcome): void
    {
        session()->flash('success', "\"{$seller->store_name}\" {$outcome}");
    }

    private function seller(): ?Seller
    {
        return app(SellerRepositoryContract::class)->findForReview($this->sellerId);
    }
}
