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
use App\Support\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * One refund request and the admin decision: approve (in full or in part, in
 * rupees typed, paise stored; pre-filled with the customer's requested amount),
 * reject with a reason, or — replacement / missing item only — resolve with no
 * refund and no money movement. The rules — amount
 * range, already settled, online-payment-refunds-whole — are the Actions'.
 */
#[Layout('cuba.layouts.master')]
class RefundRequestReview extends Component
{
    #[Locked]
    public int $requestId;

    /** approve | reject, or '' when no form is open. */
    public string $mode = '';

    public string $amountRupees = '';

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
        $this->amountRupees = $this->suggestedAmount($request)->toRupees();
        $this->decisionNote = '';
        $this->resetValidation();
    }

    public function approve(): void
    {
        $this->check([
            'amountRupees' => ['required', 'regex:/^\d{1,9}(\.\d{1,2})?$/'],
            'decisionNote' => ['nullable', 'string', 'max:1000'],
        ]);

        $request = $this->requestOrFail();
        $amount = Money::fromRupees($this->amountRupees);

        if ($amount->toPaise() <= 0 || $amount->toPaise() > (int) $request->order->grand_total_paise) {
            $this->addError('amountRupees', 'Enter an amount above ₹0 and no more than '.$request->order->grandTotal()->format().'.');
            $this->dispatch('crud-focus-invalid', field: 'amountRupees');

            return;
        }

        $this->decide(fn () => app(ApproveRefundRequestAction::class)->handle(
            $request, $amount, Auth::user(), $this->decisionNote,
        ), 'Approved. The order is now Refunded.');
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
            'onlyAmount' => app(ApproveRefundRequestAction::class)->onlyAmountFor($request->order),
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
                'amountRupees.required' => 'Enter the amount to refund.',
                'amountRupees.regex' => 'Enter rupees, with at most two decimals (e.g. 249.50).',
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
                $this->addError('amountRupees', $e->getMessage());
                $this->dispatch('crud-focus-invalid', field: 'amountRupees');

                return;
            }

            session()->flash('error', $e->getMessage());
        }

        $this->redirectRoute('admin.refund.show', ['id' => $this->requestId], navigate: true);
    }

    /**
     * An order paid online has one possible amount. Otherwise the customer's
     * requested amount, capped at the order total; the total when no lines were chosen.
     */
    private function suggestedAmount(RefundRequest $request): Money
    {
        $onlyAmount = app(ApproveRefundRequestAction::class)->onlyAmountFor($request->order);

        if ($onlyAmount !== null) {
            return $onlyAmount;
        }

        $total = $request->order->grandTotal();
        $requested = $request->requestedAmount();

        return $requested === null || $requested->greaterThan($total) ? $total : $requested;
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
