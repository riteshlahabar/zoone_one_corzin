<?php

declare(strict_types=1);

namespace Modules\Admin\Refund\Livewire;

use App\Actions\Refund\ApproveRefundRequestAction;
use App\Actions\Refund\RejectRefundRequestAction;
use App\Actions\Refund\ResolveRefundRequestAction;
use App\Exceptions\OrderTransitionDeniedException;
use App\Exceptions\PaymentFailedException;
use App\Exceptions\RefundBlockedException;
use App\Models\RefundRequest;
use App\Repositories\Contracts\RefundRequestRepositoryContract;
use App\Support\Refund\RefundQuote;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * One refund request and the admin decision: approve (what was paid for the
 * requested products goes back; the amount is shown, never typed), reject with
 * a reason, or — replacement / missing item only — resolve with no refund and
 * no money movement. The rules are the Actions'.
 */
#[Layout('cuba.layouts.master')]
class RefundRequestReview extends Component
{
    #[Locked]
    public int $requestId;

    /** approve | reject, or '' when no form is open. */
    public string $mode = '';

    public string $decisionNote = '';

    public function mount(int $id): void
    {
        $this->requestId = $id;

        abort_if($this->request() === null, 404);
    }

    public function openMode(string $mode): void
    {
        $request = $this->requestOrFail();
        $modes = ['approve', 'reject'];

        if ($request->request_type->resolvableWithoutRefund()) {
            $modes[] = 'resolve';
        }

        $this->mode = in_array($mode, $modes, true) ? $mode : '';

        $this->decisionNote = '';
        $this->resetValidation();
    }

    public function approve(): void
    {
        $this->check(['decisionNote' => ['nullable', 'string', 'max:1000']]);

        $request = $this->requestOrFail();
        $quote = RefundQuote::for($request->order, $request);

        $this->decide(
            fn () => app(ApproveRefundRequestAction::class)->handle($request, Auth::user(), $this->decisionNote),
            'Approved: '.$quote->amount->format().' refunded for '.$quote->products().'. '
                .($quote->wholeOrder ? 'The order is now Refunded.' : 'The rest of the order stays Delivered.'),
        );
    }

    public function reject(): void
    {
        $this->check(['decisionNote' => ['required', 'string', 'min:5', 'max:1000']]);

        $request = $this->requestOrFail();

        $this->decide(fn () => app(RejectRefundRequestAction::class)->handle(
            $request, Auth::user(), $this->decisionNote,
        ), 'The request is rejected.');
    }

    /** Replacement / missing item only: record the decision, move no money, order stays Delivered. */
    public function resolve(): void
    {
        $this->check(['decisionNote' => ['required', 'string', 'min:5', 'max:1000']], 'Tell the customer how this was resolved.');

        $request = $this->requestOrFail();

        $this->decide(fn () => app(ResolveRefundRequestAction::class)->handle(
            $request, Auth::user(), $this->decisionNote,
        ), 'Resolved without a refund. The order stays Delivered.');
    }

    public function render(): View
    {
        $request = $this->requestOrFail();

        return view('admin::refund.show', [
            'request' => $request,
            'quote' => RefundQuote::for($request->order, $request),
            'online' => $request->order->capturedPayment()->exists(),
        ])->layoutData([
            'pageTitle' => 'Refund request',
            'breadcrumbs' => [
                ['label' => 'Refund requests', 'route' => 'admin.refund.index'],
                ['label' => (string) $request->order?->order_number],
            ],
        ]);
    }

    /** @param  array<string, list<string>>  $rules  in on-screen order */
    private function check(array $rules, string $noteRequired = 'Tell the customer why the request is rejected.'): void
    {
        try {
            $this->validate($rules, [

                'decisionNote.required' => $noteRequired,
                'decisionNote.min' => 'The reason needs at least 5 characters.',
                'decisionNote.max' => 'Keep the note under 1000 characters.',
            ]);
        } catch (ValidationException $e) {
            foreach (array_keys($rules) as $field) {
                if ($e->validator->errors()->has($field)) {
                    $this->dispatch('crud-focus-invalid', field: $field);
                    break;
                }
            }

            throw $e;
        }
    }

    private function decide(callable $action, string $success): void
    {
        try {
            $action();
            session()->flash('success', $success);
        } catch (RefundBlockedException|OrderTransitionDeniedException|PaymentFailedException $e) {
            // Still undecided: keep the form open, with the reason under the amount.
            if ($this->mode === 'approve' && $this->requestOrFail()->isPending()) {
                $this->addError('refund', $e->getMessage());
                $this->dispatch('crud-focus-invalid', field: 'refund');

                return;
            }

            session()->flash('error', $e->getMessage());
        }

        $this->redirectRoute('admin.refund.show', ['id' => $this->requestId], navigate: true);
    }

    private function requestOrFail(): RefundRequest
    {
        return $this->request() ?? abort(404);
    }

    private function request(): ?RefundRequest
    {
        return app(RefundRequestRepositoryContract::class)->findForAdmin($this->requestId);
    }
}
