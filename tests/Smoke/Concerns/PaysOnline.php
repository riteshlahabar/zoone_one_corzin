<?php

declare(strict_types=1);

namespace Tests\Smoke\Concerns;

use App\Models\Booking;
use App\Models\Order;
use App\Models\Payment;

/** A sale whose money a real gateway captured, so ZooneOne holds it and a settlement can pay it. */
trait PaysOnline
{
    private function paidOnline(Order|Booking $sale): Order|Booking
    {
        Payment::query()->create([
            $sale instanceof Order ? 'order_id' : 'booking_id' => $sale->id,
            'gateway' => 'razorpay',
            'gateway_order_id' => 'order_'.uniqid(),
            'amount_paise' => $sale instanceof Order ? $sale->grand_total_paise : $sale->total_paise,
        ])->forceFill(['status' => 'paid', 'paid_at' => now()])->save();

        return $sale;
    }
}
