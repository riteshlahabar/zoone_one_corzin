<?php

declare(strict_types=1);

namespace Modules\Admin\ProductApproval\Livewire;

use App\Actions\Catalog\Approval\ApproveProductAction;
use App\Actions\Catalog\Approval\RejectProductAction;
use App\Exceptions\ApprovalBlockedException;
use App\Models\Item;
use App\Repositories\Contracts\ProductApprovalRepositoryContract;
use App\Support\Approval\ChangeComparison;
use App\Support\Approval\ReviewVersion;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * One product as its seller entered it, and ZooneOne's two decisions:
 * approve, or reject with a reason. For a change to a live product the old
 * and new values stand side by side. The rules are the Actions'.
 */
#[Layout('cuba.layouts.master')]
final class ProductApprovalReview extends Component
{
    #[Locked]
    public int $itemId;

    /** What this page showed when it was opened; the decision is refused when it changed since. */
    #[Locked]
    public string $version = '';

    #[Locked]
    public ?string $problem = null;

    public string $reason = '';

    public function mount(int $id): void
    {
        $this->itemId = $id;
        $this->version = app(ReviewVersion::class)->of($this->productOrFail());
    }

    public function approve(): void
    {
        $this->resetValidation();

        $this->decide(function (): string {
            $product = app(ApproveProductAction::class)->handle($this->itemId, $this->version, Auth::user());

            return "\"{$product->name}\" is approved. Customers see it while its store is published.";
        });
    }

    public function reject(): void
    {
        $this->reason = trim($this->reason);

        try {
            $this->validate(
                ['reason' => ['required', 'string', 'min:'.RejectProductAction::REASON_MIN, 'max:'.RejectProductAction::REASON_MAX]],
                [
                    'reason.required' => 'Enter the reason. The seller reads exactly this.',
                    'reason.min' => 'The reason needs at least '.RejectProductAction::REASON_MIN.' characters.',
                    'reason.max' => 'Keep the reason under '.RejectProductAction::REASON_MAX.' characters.',
                ],
            );
        } catch (ValidationException $e) {
            $this->dispatch('crud-focus-invalid', field: 'reason');

            throw $e;
        }

        $this->decide(function (): string {
            $product = app(RejectProductAction::class)->handle($this->itemId, $this->version, $this->reason, Auth::user());

            return "\"{$product->name}\" is rejected. Its seller sees your reason.";
        });
    }

    public function render(): View
    {
        $product = $this->productOrFail();
        $request = $product->isApprovedProduct() ? $product->changeRequest : null;
        $change = $request?->change();
        $compare = app(ChangeComparison::class);

        return view('admin::product-approval.review', [
            'item' => $product,
            'request' => $request,
            'rows' => $change === null ? [] : [...$compare->fields($product, $change), ...$compare->attributes($product, $change)],
            'photos' => $change === null ? null : $compare->photos($product, $change),
            'variations' => $change === null ? [] : $compare->variations($product, $change),
        ])->layoutData([
            'pageTitle' => 'Review product',
            'breadcrumbs' => [
                ['label' => 'Product Approvals', 'route' => 'admin.product-approval.index'],
                ['label' => (string) $product->name],
            ],
        ]);
    }

    /** @param  callable(): string  $decision  returns what to say afterwards */
    private function decide(callable $decision): void
    {
        $this->problem = null;

        try {
            session()->flash('success', $decision());
        } catch (ApprovalBlockedException $e) {
            if ($e->getCode() !== ApprovalBlockedException::DECIDED) {
                // Still waiting: the page now shows how it stands, and says why.
                $this->problem = $e->getMessage();
                $this->version = app(ReviewVersion::class)->of($this->productOrFail());
                $this->dispatch('crud-focus-invalid', field: 'decision');

                return;
            }

            session()->flash('error', $e->getMessage());
        }

        $next = app(ProductApprovalRepositoryContract::class)->nextWaiting($this->itemId);

        $next === null
            ? $this->redirectRoute('admin.product-approval.index', navigate: true)
            : $this->redirectRoute('admin.product-approval.show', ['id' => $next], navigate: true);
    }

    private function productOrFail(): Item
    {
        return app(ProductApprovalRepositoryContract::class)->findForReview($this->itemId) ?? abort(404);
    }
}
