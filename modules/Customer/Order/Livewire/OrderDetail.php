<?php

declare(strict_types=1);

namespace Modules\Customer\Order\Livewire;

use App\Enums\RefundReason;
use App\Support\RefundWindow;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * One of the customer's own orders: its lines, its totals, its address, and
 * the single move a customer may make on it.
 *
 * Three jobs, three concerns: LoadsOwnOrder is the customer-scoped lookup,
 * DerivesOrderProgress and DerivesStatusTrail draw the timed step strip, and
 * CancelsOwnOrder owns the cancellation form, RequestsRefund the refund /
 * return request on a delivered order. The class itself only renders.
 */
#[Layout('customer::layouts.app')]
#[Title('Order details — ZOONE ONE')]
final class OrderDetail extends Component
{
    use Concerns\CancelsOwnOrder;
    use Concerns\DerivesOrderProgress;
    use Concerns\DerivesStatusTrail;
    use Concerns\LoadsOwnOrder;
    use Concerns\RequestsRefund;
    use WithFileUploads;

    public function render(): View
    {
        $order = $this->orderOrFail();

        return view('customer::order.detail', [
            'refundable' => $this->canRequestRefund($order),
            'refundRequest' => $order->refundRequest,
            'refundReasons' => RefundReason::cases(),
            'refundWindowDays' => app(RefundWindow::class)->days(),
            'order' => $order,
            'trail' => $this->statusTrail($order),
            'stopped' => $this->isStopped($order->status),
            'tone' => $this->statusTone($order->status),
            'headline' => $this->progressHeadline($order),
            'cancellable' => $this->canCancel($order),
        ]);
    }
}
