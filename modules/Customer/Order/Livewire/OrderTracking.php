<?php

declare(strict_types=1);

namespace Modules\Customer\Order\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Where is my order? The same four stages as the detail screen, with the
 * store's own contact details and the address the order is going to.
 *
 * There is nothing here the order row does not already know: no carrier, no
 * rider, no live position, because the domain has none of those. The screen
 * shows the status trail the state machine has actually written and says so.
 */
#[Layout('customer::layouts.app')]
#[Title('Track your order — ZOONE ONE')]
final class OrderTracking extends Component
{
    use Concerns\DerivesOrderProgress;
    use Concerns\LoadsOwnOrder;
    use Concerns\LooksUpOwnOrder;

    public function render(): View
    {
        $order = $this->orderOrFail();

        return view('customer::order.tracking', [
            'order' => $order,
            'milestones' => $this->milestones($order),
            'stopped' => $this->isStopped($order->status),
            'tone' => $this->statusTone($order->status),
            'headline' => $this->progressHeadline($order),
        ]);
    }
}
