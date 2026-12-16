<?php

declare(strict_types=1);

namespace Modules\Admin\Order\Livewire\Concerns;

use App\Actions\Order\CancelOrderAction;
use App\Actions\Order\ForceOrderStatusAction;
use App\Actions\Order\RefundOrderAction;
use App\Enums\OrderActor;
use App\Enums\OrderStatus;
use App\Exceptions\OrderTransitionDeniedException;
use App\Exceptions\PaymentFailedException;
use App\Models\Order;
use App\Payment\Exceptions\GatewayRefusedException;
use App\StateMachine\OrderStateMachine;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * The three admin moves on an order: cancel, move one step on, refund. Which
 * of them shows at all is OrderStateMachine::next(…, OrderActor::Admin); what
 * each does is its Action's job. This trait validates and delegates.
 *
 * Authorisation is EnsureAdmin, registered as persistent Livewire middleware,
 * so the /livewire/update request behind each button is gated too.
 */
trait RunsAdminOrderActions
{
    /** cancel | status | refund, or '' when no form is open. */
    public string $panel = '';

    public string $targetStatus = '';

    public string $actionReason = '';

    public function openPanel(string $panel): void
    {
        $this->panel = in_array($panel, ['cancel', 'status', 'refund'], true) ? $panel : '';
        $this->targetStatus = '';
        $this->actionReason = '';
        $this->resetValidation();
    }

    public function closePanel(): void
    {
        $this->openPanel('');
    }

    public function cancelOrder(): void
    {
        $order = $this->orderOrFail();
        $this->validateAction(false);

        $this->runAction(fn () => app(CancelOrderAction::class)->handle(
            $order, OrderActor::Admin, trim($this->actionReason), Auth::user(),
        ), 'The order is cancelled and its stock is back on the shelf.');
    }

    public function forceStatus(): void
    {
        $order = $this->orderOrFail();
        $this->validateAction(true, $order);

        $this->runAction(fn () => app(ForceOrderStatusAction::class)->handle(
            $order, OrderStatus::from($this->targetStatus), Auth::user(), trim($this->actionReason),
        ), 'The order has moved on.');
    }

    public function refundOrder(): void
    {
        $order = $this->orderOrFail();
        $this->validateAction(false);

        $this->runAction(fn () => app(RefundOrderAction::class)->handle(
            $order, OrderActor::Admin, Auth::user(), trim($this->actionReason),
        ), 'The refund is recorded and the order is now Refunded.');
    }

    /** @return list<OrderStatus> step moves only; cancel and refund have their own buttons */
    protected function stepTargets(Order $order): array
    {
        return array_values(array_filter(
            app(OrderStateMachine::class)->next($order->status, OrderActor::Admin),
            fn (OrderStatus $s): bool => ! in_array($s, [OrderStatus::Cancelled, OrderStatus::Refunded], true),
        ));
    }

    protected function adminMay(Order $order, OrderStatus $target): bool
    {
        return app(OrderStateMachine::class)->allows($order->status, $target, OrderActor::Admin);
    }

    private function validateAction(bool $withTarget, ?Order $order = null): void
    {
        $rules = ['actionReason' => ['required', 'string', 'min:5', 'max:500']];

        if ($withTarget && $order !== null) {
            $allowed = array_map(fn (OrderStatus $s): string => $s->value, $this->stepTargets($order));
            $rules = ['targetStatus' => ['required', Rule::in($allowed)]] + $rules;
        }

        try {
            $this->validate($rules, [
                'targetStatus.required' => 'Choose the status to move this order to.',
                'targetStatus.in' => 'That status is not a legal next step for this order.',
                'actionReason.required' => 'Give a reason — it is kept on the order.',
                'actionReason.min' => 'The reason needs at least 5 characters.',
                'actionReason.max' => 'Keep the reason under 500 characters.',
            ]);
        } catch (ValidationException $e) {
            $first = $e->validator->errors()->has('targetStatus') ? 'targetStatus' : 'actionReason';
            $this->dispatch('crud-focus-invalid', field: $first);

            throw $e;
        }
    }

    private function runAction(callable $action, string $success): void
    {
        try {
            $action();
            session()->flash('success', $success);
        } catch (OrderTransitionDeniedException|PaymentFailedException $e) {
            session()->flash('error', $e->getMessage());
        } catch (GatewayRefusedException $e) {
            session()->flash('error', "The online refund did not go through. Nothing has changed, so you can try again. ({$e->getMessage()})");
        }

        $this->redirectRoute('admin.order.show', ['id' => $this->orderId], navigate: true);
    }
}
