<?php

declare(strict_types=1);

namespace Modules\Admin\Order\Livewire;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Repositories\Contracts\OrderRepositoryContract;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Menu 7 — one order, everything recorded against it, and the admin moves on
 * it (reinstated 10-12-2026): cancel, move one step on, refund. Every move
 * goes through the state machine as OrderActor::Admin — see
 * Concerns/RunsAdminOrderActions.
 */
#[Layout('cuba.layouts.master')]
class OrderDetail extends Component
{
    use Concerns\RunsAdminOrderActions;

    #[Locked]
    public int $orderId;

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
            'stepTargets' => $this->stepTargets($order),
            'mayCancel' => $this->adminMay($order, OrderStatus::Cancelled),
            // Or marked refunded before its online payment arrived, and that money is still held.
            'mayRefund' => $this->adminMay($order, OrderStatus::Refunded)
                || ($order->status === OrderStatus::Refunded && $order->capturedPayment()->exists()),
        ])->layoutData([
            'pageTitle' => $order->order_number,
            'breadcrumbs' => [
                ['label' => 'Orders', 'route' => 'admin.order.index'],
                ['label' => $order->order_number],
            ],
        ]);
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
