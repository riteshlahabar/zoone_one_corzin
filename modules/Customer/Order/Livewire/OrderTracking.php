<?php

declare(strict_types=1);

namespace Modules\Customer\Order\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Where is my order? The same timed steps as the detail screen, with the
 * store's own contact details and the address the order is going to.
 *
 * There is nothing here the order row does not already know: no carrier, no
 * rider, no live position, because the domain has none of those. The screen
 * shows the status trail the state machine has actually written and says so.
 *
 * Near-realtime by wire:poll (shared hosting: no sockets). The view polls
 * every 15s while the tab is visible and drops the attribute once the order
 * is final, so a delivered or closed order costs no further requests. Each
 * poll is the same scoped lookup: one order, its lines, store and events.
 */
#[Layout('customer::layouts.app')]
#[Title('Track your order — ZOONE ONE')]
final class OrderTracking extends Component
{
    use Concerns\DerivesOrderProgress;
    use Concerns\DerivesStatusTrail;
    use Concerns\LoadsOwnOrder;
    use Concerns\LooksUpOwnOrder;

    public function render(): View
    {
        $order = $this->orderOrFail();
        $trail = $this->statusTrail($order);

        return view('customer::order.tracking', [
            'order' => $order,
            'trail' => $trail,
            'updates' => $this->reachedNewestFirst($trail),
            'stopped' => $this->isStopped($order->status),
            'tone' => $this->statusTone($order->status),
            'headline' => $this->progressHeadline($order),
            'polling' => ! $this->isFinal($order->status),
        ]);
    }
}
