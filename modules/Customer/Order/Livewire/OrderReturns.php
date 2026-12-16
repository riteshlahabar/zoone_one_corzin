<?php

declare(strict_types=1);

namespace Modules\Customer\Order\Livewire;

use App\Actions\Refund\RequestRefundAction;
use App\Enums\OrderStatus;
use App\Enums\RefundReason;
use App\Enums\RefundRequestType;
use App\Exceptions\RefundBlockedException;
use App\Livewire\Concerns\WithGuardedUploads;
use App\Models\Order;
use App\Support\Refund\RefundQuote;
use App\Support\RefundWindow;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Returns & Refunds for one of the customer's own delivered orders
 * (zoone_one_returns_refunds.html). Three states: the form (delivered, window
 * open, no request yet), the raised request with its id and status, or a
 * plain message saying why no request can be raised.
 *
 * LoadsOwnOrder scopes every lookup to the signed-in customer, so another
 * customer's order id is a 404. RequestRefundAction owns every rule.
 */
#[Layout('customer::layouts.app')]
#[Title('Returns & Refunds — ZOONE ONE')]
final class OrderReturns extends Component
{
    use Concerns\LoadsOwnOrder {
        mount as loadOwnOrder;
    }
    use Concerns\ValidatesReturnRequest;
    use WithGuardedUploads;

    /** @var array<int, bool> order line id => ticked */
    public array $include = [];

    /** @var array<int, int|string> order line id => qty */
    public array $quantities = [];

    public string $requestType = 'return_refund';

    public string $reason = '';

    public string $note = '';

    /** @var TemporaryUploadedFile|null */
    public $photo = null;

    public function mount(int $id): void
    {
        $this->loadOwnOrder($id);

        foreach ($this->orderOrFail()->lines as $line) {
            $this->include[$line->id] = false;
            $this->quantities[$line->id] = (int) $line->quantity;
        }
    }

    protected function uploadLimits(): array
    {
        return ['photo' => RequestRefundAction::PHOTO_MAX_KILOBYTES];
    }

    public function submit(): void
    {
        $order = $this->orderOrFail();

        if (! $this->canRequest($order)) {
            return;
        }

        $picked = $this->validateReturnRequest($order);

        try {
            $request = app(RequestRefundAction::class)->handle(
                $order,
                Auth::user(),
                RefundRequestType::from($this->requestType),
                RefundReason::from($this->reason),
                $picked,
                $this->note,
                $this->photo,
            );
            session()->flash('success', "Request #{$request->id} is in. We will let you know the decision.");
        } catch (RefundBlockedException $e) {
            session()->flash('error', $e->getMessage());
        }

        $this->redirectRoute('customer.order.returns', ['id' => $order->id]);
    }

    public function render(): View
    {
        $order = $this->orderOrFail()->load([
            'seller:id,seller_account_id,is_published,store_name,phone,return_policy',
            'refundRequest.lines.orderLine.item:id,parent_item_id,image_path',
            'refundRequest.lines.orderLine.item.parent:id,image_path',
        ]);
        $window = app(RefundWindow::class);

        $refundRequest = $order->refundRequest;

        return view('customer::order.returns', [
            'order' => $order,
            'refundRequest' => $refundRequest,
            'eligible' => $this->canRequest($order),
            'blockedReason' => $this->blockedReason($order, $window),
            'windowDays' => $window->days(),
            'closesAt' => $window->closesAt($order),
            'requestTypes' => RefundRequestType::cases(),
            'reasons' => RefundReason::cases(),
            'quote' => $refundRequest === null ? $this->summary($order) : RefundQuote::for($order, $refundRequest),
        ]);
    }

    private function canRequest(Order $order): bool
    {
        return $order->refundRequest === null && app(RefundWindow::class)->isOpen($order);
    }

    private function blockedReason(Order $order, RefundWindow $window): string
    {
        if ($order->status !== OrderStatus::Delivered) {
            return 'Returns and refunds open once this order is delivered. It is '.mb_strtolower($order->status->label()).' right now.';
        }

        return "The return window for this order closed {$window->days()} ".($window->days() === 1 ? 'day' : 'days').' after delivery.';
    }

    /** What the ticked lines would refund, priced as the Action will. Null while nothing is ticked. */
    private function summary(Order $order): ?RefundQuote
    {
        $picked = [];

        foreach ($order->lines as $line) {
            $qty = filter_var($this->quantities[$line->id] ?? 0, FILTER_VALIDATE_INT);

            if (! empty($this->include[$line->id]) && $qty !== false && $qty >= 1 && $qty <= (int) $line->quantity) {
                $picked[(int) $line->id] = $qty;
            }
        }

        return $picked === [] ? null : RefundQuote::forQuantities($order, $picked);
    }
}
