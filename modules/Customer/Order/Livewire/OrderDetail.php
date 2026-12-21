<?php

declare(strict_types=1);

namespace Modules\Customer\Order\Livewire;

use App\Support\Refund\RefundableProducts;
use App\Support\RefundWindow;
use App\Support\Review\ReviewChecklist;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * One of the customer's own orders: its lines, its totals, its address, and
 * the single move a customer may make on it.
 *
 * LoadsOwnOrder is the customer-scoped lookup, DerivesOrderProgress and
 * DerivesStatusTrail draw the timed step strip, and CancelsOwnOrder owns the
 * cancellation form. A return / refund is raised on its own page
 * (OrderReturns); this screen links there and shows each request's status.
 */
#[Layout('customer::layouts.app')]
#[On('purchase-reviewed')]
#[Title('Order details')]
final class OrderDetail extends Component
{
    use Concerns\CancelsOwnOrder;
    use Concerns\DerivesOrderProgress;
    use Concerns\DerivesStatusTrail;
    use Concerns\LoadsOwnOrder;

    public function render(): View
    {
        $order = $this->orderOrFail();
        $window = app(RefundWindow::class);

        return view('customer::order.detail', [
            'refundable' => $window->isOpen($order) && RefundableProducts::of($order) !== [],
            'refundWindowDays' => $window->days(),
            'order' => $order,
            'checklist' => ReviewChecklist::of($order),
            'trail' => $this->statusTrail($order),
            'stopped' => $this->isStopped($order->status),
            'tone' => $this->statusTone($order->status),
            'headline' => $this->progressHeadline($order),
            'cancellable' => $this->canCancel($order),
        ]);
    }
}
