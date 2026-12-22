<?php

declare(strict_types=1);

namespace Modules\Customer\Checkout\Livewire;

use App\Actions\Payment\CancelUnpaidAction;
use App\Actions\Payment\ConfirmCheckoutPaymentAction;
use App\Actions\Payment\StartCheckoutPaymentAction;
use App\Booking\BookingPaymentPosition;
use App\Enums\BookingStatus;
use App\Enums\OrderStatus;
use App\Exceptions\PaymentFailedException;
use App\Models\Booking;
use App\Models\Order;
use App\Models\Payment;
use App\Payment\Data\GatewayCallback;
use App\Payment\OnlinePayments;
use App\Support\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Requirements 7.1 and 7.3: one online payment for a checkout's store orders,
 * or for one booking. The customer may retry within 30 minutes (answer 7);
 * after that the orders are cancelled by `payments:cancel-unpaid`.
 *
 * Only the signed-in customer's own orders or booking are ever loaded.
 */
#[Layout('customer::layouts.app')]
#[Title('Payment')]
final class PayPage extends Component
{
    #[Locked]
    public string $reference;

    public ?string $notice = null;

    public function mount(string $reference): void
    {
        $this->reference = $reference;
        abort_if($this->orders()->isEmpty() && $this->booking() === null, 404);
    }

    public function pay(): void
    {
        $this->notice = null;

        try {
            $payments = $this->booking() !== null
                ? app(StartCheckoutPaymentAction::class)->forBooking($this->booking())
                : app(StartCheckoutPaymentAction::class)->forOrders($this->reference, (int) Auth::id());
        } catch (PaymentFailedException $e) {
            $this->notice = $e->getMessage();

            return;
        }

        $this->dispatch('zo-pay-open', options: app(OnlinePayments::class)->checkoutOptions(
            (string) $payments->first()->gateway_order_id,
            (int) $payments->sum('amount_paise'),
            $this->booking() !== null ? 'Booking '.$this->reference : $payments->count().' store order(s)',
            Auth::user(),
        ));
    }

    public function confirm(string $orderId, string $paymentId, string $signature): void
    {
        if (strlen($orderId) > 64 || strlen($paymentId) > 64 || strlen($signature) > 128 || ! $this->ownsGatewayOrder($orderId)) {
            $this->notice = 'That payment does not belong to this checkout.';

            return;
        }

        try {
            app(ConfirmCheckoutPaymentAction::class)->fromCheckout(new GatewayCallback($orderId, $paymentId, $signature));
        } catch (PaymentFailedException $e) {
            $this->notice = $e->getMessage();

            return;
        }

        $booking = $this->booking();

        if ($booking !== null && in_array($booking->status, BookingStatus::stopped(), true)) {
            $this->notice = 'This booking was cancelled before your payment arrived. '.BookingPaymentPosition::of($booking)->afterCancelling();

            return;
        }

        if ($booking !== null) {
            session()->flash('success', 'Payment received. Your booking has been sent to the provider.');
            $this->redirectRoute('customer.booking.confirmation', ['id' => $booking->id], navigate: false);

            return;
        }

        $orders = $this->orders();
        session()->flash('success', 'Payment received. '.$orders->count().' '.str('order')->plural($orders->count()).' sent to the '.str('store')->plural($orders->count()).'.');

        $orders->count() === 1
            ? $this->redirectRoute('customer.order.confirmation', ['id' => $orders->first()->id], navigate: false)
            : $this->redirectRoute('customer.orders', navigate: false);
    }

    public function failed(): void
    {
        $this->notice = 'The payment was not completed. Nothing was charged. You can try again within the time shown.';
    }

    public function render(): View
    {
        $orders = $this->orders();
        $booking = $this->booking();
        $created = $booking?->created_at ?? $orders->min('created_at');
        $pending = $booking !== null
            ? $booking->status === BookingStatus::PendingPayment
            : $orders->contains(fn (Order $o): bool => $o->status === OrderStatus::PendingPayment);

        return view('customer::checkout.pay', [
            'orders' => $orders,
            'booking' => $booking,
            'total' => Money::fromPaise($booking !== null ? (int) $booking->total_paise : (int) $orders->sum('grand_total_paise')),
            'pending' => $pending,
            'payBy' => $created?->copy()->addMinutes(CancelUnpaidAction::MINUTES),
            'simulated' => app(OnlinePayments::class)->isSimulated(),
        ]);
    }

    /** @return Collection<int, Order> */
    private function orders(): Collection
    {
        return Order::query()->with('seller:id,store_name')
            ->where('checkout_reference', $this->reference)
            ->where('customer_id', (int) Auth::id())
            ->orderBy('id')->get();
    }

    private function booking(): ?Booking
    {
        return Booking::query()->where('reference', $this->reference)->where('customer_id', (int) Auth::id())->first();
    }

    private function ownsGatewayOrder(string $gatewayOrderId): bool
    {
        $booking = $this->booking();

        return Payment::query()->where('gateway_order_id', $gatewayOrderId)
            ->where(fn ($q) => $booking !== null
                ? $q->where('booking_id', $booking->id)
                : $q->whereIn('order_id', $this->orders()->pluck('id')))
            ->exists();
    }
}
