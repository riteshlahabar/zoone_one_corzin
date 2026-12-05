<?php

declare(strict_types=1);

namespace Modules\Customer\Order\Livewire\Concerns;

use App\Actions\Order\CancelOrderAction;
use App\Enums\OrderActor;
use App\Enums\OrderStatus;
use App\Exceptions\OrderTransitionDeniedException;
use App\Models\Order;
use App\StateMachine\OrderStateMachine;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * "Request cancellation" from the order detail design, wired to the real move.
 *
 * Two things this deliberately does not decide: whether cancelling is allowed
 * at all — OrderStateMachine::next() answers that as OrderActor::Customer, so
 * a dispatched order simply has no button — and what cancelling does, which is
 * CancelOrderAction's job. The screen validates the reason and delegates.
 */
trait CancelsOwnOrder
{
    public bool $cancelling = false;

    public string $cancelReason = '';

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'cancelReason' => ['required', 'string', 'min:10', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'cancelReason.required' => 'Please tell the store why you are cancelling this order.',
            'cancelReason.min' => 'Give at least 10 characters — the store is shown exactly this.',
            'cancelReason.max' => 'Keep the reason under 500 characters.',
        ];
    }

    public function askToCancel(): void
    {
        if (! $this->canCancel($this->orderOrFail())) {
            session()->flash('error', 'This order can no longer be cancelled.');

            return;
        }

        $this->cancelling = true;
        $this->cancelReason = '';
        $this->resetValidation();
    }

    public function dismissCancel(): void
    {
        $this->cancelling = false;
        $this->cancelReason = '';
        $this->resetValidation();
    }

    public function cancelOrder(): void
    {
        $order = $this->orderOrFail();

        // Re-checked after the screen was drawn: the store may have dispatched
        // the order in the meantime, which closes the window for good.
        if (! $this->canCancel($order)) {
            session()->flash('error', 'This order can no longer be cancelled.');
            $this->dismissCancel();

            return;
        }

        $this->validateReason();

        try {
            app(CancelOrderAction::class)->handle(
                order: $order,
                actor: OrderActor::Customer,
                reason: trim($this->cancelReason),
                by: Auth::user(),
            );

            session()->flash('success', 'Your order has been cancelled.');
        } catch (OrderTransitionDeniedException $e) {
            session()->flash('error', $e->getMessage());
        }

        $this->dismissCancel();
    }

    /** The state machine decides, as the customer — never the screen. */
    protected function canCancel(Order $order): bool
    {
        return in_array(
            OrderStatus::Cancelled,
            app(OrderStateMachine::class)->next($order->status, OrderActor::Customer),
            true,
        );
    }

    /**
     * chrome.js owns the scroll-to and the highlight; the screen only names the
     * field that failed, per docs/rules/validation.md.
     */
    private function validateReason(): void
    {
        try {
            $this->validate();
        } catch (ValidationException $e) {
            $this->dispatch('crud-focus-invalid', field: 'cancelReason');

            throw $e;
        }
    }
}
