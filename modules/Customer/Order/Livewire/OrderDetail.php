<?php

declare(strict_types=1);

namespace Modules\Customer\Order\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * One of the customer's own orders: its lines, its totals, its address, and
 * the single move a customer may make on it.
 *
 * Three jobs, three concerns: LoadsOwnOrder is the customer-scoped lookup,
 * DerivesOrderProgress turns the status into the design's four-step strip, and
 * CancelsOwnOrder owns the cancellation form. The class itself only renders.
 */
#[Layout('customer::layouts.app')]
#[Title('Order details — ZOONE ONE')]
final class OrderDetail extends Component
{
    use Concerns\CancelsOwnOrder;
    use Concerns\DerivesOrderProgress;
    use Concerns\LoadsOwnOrder;

    public function render(): View
    {
        $order = $this->orderOrFail();

        return view('customer::order.detail', [
            'order' => $order,
            'milestones' => $this->milestones($order),
            'stopped' => $this->isStopped($order->status),
            'tone' => $this->statusTone($order->status),
            'headline' => $this->progressHeadline($order),
            'cancellable' => $this->canCancel($order),
        ]);
    }
}
