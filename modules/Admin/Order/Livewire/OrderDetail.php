<?php

declare(strict_types=1);

namespace Modules\Admin\Order\Livewire;

use App\Models\Order;
use App\Repositories\Contracts\OrderRepositoryContract;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Menu 7 — one order, everything recorded against it, and the three powers
 * admin has over it: cancel, force a status, refund.
 *
 * Each power is its own trait because each is a separate authorisation story
 * and each would change for its own reasons. What this class owns is the part
 * they share: loading the order, and which panel is open — only one at a time,
 * so an operator cannot have a cancellation reason typed into one box while
 * confirming a refund in another.
 *
 * It takes no decision itself. Every button delegates to app/Actions, and what
 * is offered comes from OrderStateMachine, never from a list written here.
 */
#[Layout('cuba.layouts.master')]
class OrderDetail extends Component
{
    use Concerns\CancelsAnOrder;
    use Concerns\FocusesThePanel;
    use Concerns\ForcesOrderStatus;
    use Concerns\RefundsAnOrder;

    /** The panels a button may open. Anything else is ignored. */
    private const PANELS = ['cancel', 'force', 'refund'];

    public int $orderId;

    /** Which panel is open: 'cancel', 'force', 'refund', or '' for none. */
    public string $panel = '';

    public function mount(int $id): void
    {
        $this->orderId = $id;

        abort_if($this->order() === null, 404);
    }

    public function render(): View
    {
        $order = $this->orderOrFail();

        return view('admin::order.detail', [
            'order' => $order,
            'mayCancel' => $this->mayCancel($order),
            'forceOptions' => $this->forceOptions($order),
            'refundable' => $this->refundablePayment($order),
        ])->layoutData([
            'pageTitle' => $order->order_number,
            'breadcrumbs' => [
                ['label' => 'Orders', 'route' => 'admin.order.index'],
                ['label' => $order->order_number],
            ],
        ]);
    }

    public function openPanel(string $panel): void
    {
        if (! in_array($panel, self::PANELS, true)) {
            return;
        }

        $this->panel = $panel;
        $this->resetValidation();
    }

    public function closePanel(): void
    {
        $this->panel = '';
        $this->resetValidation();
    }

    /**
     * The admin load path: unscoped, because the console legitimately reaches
     * every order. The scoping that matters here is EnsureAdmin on the route,
     * not a where clause.
     *
     * @throws NotFoundHttpException
     */
    private function orderOrFail(): Order
    {
        $order = $this->order();

        abort_if($order === null, 404);

        return $order;
    }

    private function order(): ?Order
    {
        return app(OrderRepositoryContract::class)->findForDetail($this->orderId);
    }
}
