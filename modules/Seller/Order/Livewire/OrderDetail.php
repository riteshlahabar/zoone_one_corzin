<?php

declare(strict_types=1);

namespace Modules\Seller\Order\Livewire;

use App\Enums\OrderActor;
use App\Enums\OrderStatus;
use App\Exceptions\OrderTransitionDeniedException;
use App\Models\Order;
use App\Repositories\Contracts\OrderRepositoryContract;
use App\StateMachine\OrderStateMachine;
use App\Support\ReturnStreak;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Modules\Seller\Shell\CurrentStore;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * One order, and the moves this store may make on it. The only screen in the
 * panel that changes an order's status.
 *
 * Two things it deliberately does not do:
 *
 *  - It does not decide which buttons to show. OrderStateMachine::next() does,
 *    as OrderActor::Seller, so the panel cannot offer a move the table forbids.
 *  - It does not load by id alone. findForSeller() scopes to the signed-in
 *    store, so another store's order number in the URL is a 404, not a leak.
 */
#[Layout('cuba.layouts.master')]
final class OrderDetail extends Component
{
    use Concerns\MovesOrderStatus;

    public int $orderId;

    /** The status a pending reason belongs to, or null when nothing is pending. */
    public ?string $pendingTarget = null;

    public string $reason = '';

    public function mount(int $id): void
    {
        $this->orderId = $id;

        // 404 rather than 403: a store has no business learning that an order
        // it may not see exists at all.
        abort_if($this->order() === null, 404);
    }

    public function render(): View
    {
        $order = $this->orderOrFail();

        return view('seller-order::detail', [
            'order' => $order,
            'moves' => $this->availableMoves($order),
            'labels' => $this->moveLabels($order),
            'returnNotice' => $this->returnNotice($order),
        ])->layoutData([
            'pageTitle' => $order->order_number,
            'breadcrumbs' => [
                ['label' => 'Orders', 'route' => 'seller.order.incoming'],
                ['label' => $order->order_number],
            ],
        ]);
    }

    /**
     * Performs a move, or opens the reason box when the move needs one.
     *
     * The target arrives as a string from a button. It is checked against the
     * machine before anything happens, so a hand-posted status is refused here
     * as well as inside the Action.
     */
    public function move(string $target): void
    {
        $order = $this->orderOrFail();
        $status = OrderStatus::tryFrom($target);

        if ($status === null || ! in_array($status, $this->availableMoves($order), true)) {
            session()->flash('error', 'That is not a move you can make on this order now.');
            $this->reloadScreen();

            return;
        }

        if ($this->needsReason($status) && $this->pendingTarget !== $status->value) {
            $this->askForReason($status);

            return;
        }

        $this->apply($order, $status);
    }

    public function cancelReason(): void
    {
        $this->pendingTarget = null;
        $this->reason = '';
        $this->resetValidation();
    }

    /** @return list<OrderStatus> */
    private function availableMoves(Order $order): array
    {
        $allowed = app(OrderStateMachine::class)->next($order->status, OrderActor::Seller);

        // A target the machine allows but no Action implements would render a
        // button that throws on click, so the map has the final say.
        return array_values(array_filter(
            $allowed,
            fn (OrderStatus $status): bool => isset($this->actionMap()[$status->value]),
        ));
    }

    /** @return array<string, string> */
    private function moveLabels(Order $order): array
    {
        $labels = [];

        foreach ($this->availableMoves($order) as $status) {
            $labels[$status->value] = $this->moveLabel($status, $order);
        }

        return $labels;
    }

    /** Only while the order waits for this store's decision, which is what it is for. */
    private function returnNotice(Order $order): ?string
    {
        return $order->status === OrderStatus::Placed
            ? ReturnStreak::notice(app(ReturnStreak::class)->forCustomer((int) $order->customer_id))
            : null;
    }

    private function askForReason(OrderStatus $status): void
    {
        $this->pendingTarget = $status->value;
        $this->reason = '';
        $this->resetValidation();
    }

    private function apply(Order $order, OrderStatus $status): void
    {
        if ($this->needsReason($status)) {
            $this->validate(
                ['reason' => ['required', 'string', 'min:10', 'max:1000']],
                [
                    'reason.required' => 'Tell the customer why you cannot take this order.',
                    'reason.min' => 'Give at least 10 characters — the customer is shown exactly this.',
                    'reason.max' => 'Keep the reason under 1000 characters.',
                ],
            );
        }

        try {
            $moved = $this->runMove($order, $status, auth()->user(), $this->reason);
            session()->flash('success', $this->moveMessage($status, $moved));
        } catch (OrderTransitionDeniedException $e) {
            // The machine refused after the screen was drawn — someone else
            // moved the order in between. Report it rather than swallow it.
            session()->flash('error', $e->getMessage());
        }

        $this->cancelReason();
        $this->reloadScreen();
    }

    /**
     * Reloads this screen over wire:navigate after a move. The layout around a
     * Livewire component — the flash banner and the sidebar's "Incoming" badge
     * — is drawn once per page, so without this the seller would see neither
     * the outcome nor the new count until their next full page load.
     */
    private function reloadScreen(): void
    {
        $this->redirectRoute('seller.order.show', ['id' => $this->orderId], navigate: true);
    }

    /** @throws NotFoundHttpException */
    private function orderOrFail(): Order
    {
        $order = $this->order();

        abort_if($order === null, 404);

        return $order;
    }

    /** Scoped to the signed-in store, every time — never Order::find(). */
    private function order(): ?Order
    {
        return app(OrderRepositoryContract::class)->findForSeller(
            $this->orderId,
            (int) app(CurrentStore::class)->orFail()->id,
        );
    }
}
