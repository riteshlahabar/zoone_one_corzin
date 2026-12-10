<?php

declare(strict_types=1);

namespace Modules\Customer\Order\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * The thank-you screen a customer lands on straight after checkout.
 *
 * It is a read of one order and nothing else — it places nothing, charges
 * nothing and moves no status, so re-opening the URL later is harmless. The
 * order is loaded scoped to the signed-in customer, so the id in the address
 * bar cannot be edited into somebody else's receipt.
 */
#[Layout('customer::layouts.app')]
#[Title('Order confirmed — ZOONE ONE')]
final class OrderConfirmation extends Component
{
    use Concerns\DerivesOrderProgress;
    use Concerns\DerivesStatusTrail;
    use Concerns\LoadsOwnOrder;

    public function render(): View
    {
        $order = $this->orderOrFail();

        return view('customer::order.confirmation', [
            'order' => $order,
            'trail' => $this->statusTrail($order),
            'stopped' => $this->isStopped($order->status),
            'tone' => $this->statusTone($order->status),
            'headline' => $this->progressHeadline($order),
        ]);
    }
}
