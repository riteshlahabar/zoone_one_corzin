<?php

declare(strict_types=1);

namespace Modules\Customer\Payment\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * The Pay now button on an order's or a booking's own page. Opens Razorpay
 * there and then; the page shows it only while the payment is still wanted.
 */
final class PayNow extends Component
{
    use Concerns\TakesPayment;

    public function mount(string $reference): void
    {
        $this->payReference = $reference;
    }

    public function pay(): void
    {
        $this->openPayment((string) $this->payReference);
    }

    public function render(): View
    {
        return view('customer::payment.pay-now');
    }
}
