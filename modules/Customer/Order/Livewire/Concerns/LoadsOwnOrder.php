<?php

declare(strict_types=1);

namespace Modules\Customer\Order\Livewire\Concerns;

use App\Models\Order;
use App\Repositories\Contracts\OrderRepositoryContract;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The one way the three per-order screens load their order.
 *
 * `mount(int $id)` takes the scalar on purpose. SubstituteBindings runs before
 * the `customer` gate, so a model type-hint would fetch the row before anyone
 * had checked who was asking; the id is resolved here instead, through the
 * repository lookup that carries the signed-in customer id in its where
 * clause. Another customer's order number in the URL is therefore a 404 and
 * never a receipt — and it is re-checked on every render, not only on mount,
 * exactly as modules/Seller/Order/Livewire/OrderDetail does.
 */
trait LoadsOwnOrder
{
    public int $orderId = 0;

    public function mount(int $id): void
    {
        $this->orderId = $id;

        // 404 rather than 403: a customer has no business learning that an
        // order they may not see exists at all.
        abort_if($this->ownOrder() === null, 404);
    }

    /** @throws NotFoundHttpException */
    protected function orderOrFail(): Order
    {
        $order = $this->ownOrder();

        abort_if($order === null, 404);

        return $order;
    }

    /** Scoped to the signed-in customer, every time — never Order::find(). */
    private function ownOrder(): ?Order
    {
        return app(OrderRepositoryContract::class)->findForCustomer(
            $this->orderId,
            (int) Auth::id(),
        );
    }
}
