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
 * Menu 7 — one order and everything recorded against it, read-only.
 *
 * Decision 05-12: an order is between the customer and the seller; admin does
 * not control it. So this screen has no buttons that move an order — no
 * cancel, no forced status, no refund. It shows what happened.
 */
#[Layout('cuba.layouts.master')]
class OrderDetail extends Component
{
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
