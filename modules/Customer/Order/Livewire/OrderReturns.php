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
use App\Support\Refund\RefundableProducts;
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
 * (zoone_one_returns_refunds.html): every request raised on the order with its
 * products and status, the form for the products still open (delivered, window
 * open, no request waiting), or a plain message saying why there is none.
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

        foreach (RefundableProducts::of($this->orderOrFail()) as $lineId => $qty) {
            $this->include[$lineId] = false;
            $this->quantities[$lineId] = $qty;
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
            'refundRequests.lines.orderLine.item:id,parent_item_id,image_path',
            'refundRequests.lines.orderLine.item.parent:id,image_path',
        ]);
        $window = app(RefundWindow::class);
        $eligible = $this->canRequest($order);

        // The side column follows the form, or the latest request when there is no form.
        $latest = $eligible ? null : $order->refundRequests->last();

        return view('customer::order.returns', [
            'order' => $order,
            'openQuantities' => RefundableProducts::of($order),
            'refundRequest' => $latest,
            'eligible' => $eligible,
            'blockedReason' => $this->blockedReason($order, $window),
            'windowDays' => $window->days(),
            'closesAt' => $window->closesAt($order),
            'requestTypes' => RefundRequestType::cases(),
            'reasons' => RefundReason::cases(),
            'quote' => $latest === null ? $this->summary($order) : RefundQuote::for($order, $latest),
        ]);
    }

    private function canRequest(Order $order): bool
    {
        return app(RefundWindow::class)->isOpen($order) && RefundableProducts::of($order) !== [];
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

        foreach (RefundableProducts::of($order) as $lineId => $open) {
            $qty = filter_var($this->quantities[$lineId] ?? 0, FILTER_VALIDATE_INT);

            if (! empty($this->include[$lineId]) && $qty !== false && $qty >= 1 && $qty <= $open) {
                $picked[$lineId] = $qty;
            }
        }

        return $picked === [] ? null : RefundQuote::forQuantities($order, $picked, $order->refundedQuantities());
    }
}
