<?php

declare(strict_types=1);

namespace Tests\Smoke\Booking\Concerns;

use App\Actions\Booking\CompleteBookingAction;
use App\Actions\Booking\StartBookingAction;
use App\Actions\Wallet\RecordOrderDeliveryAction;
use App\Enums\BusinessType;
use App\Enums\DeliveryType;
use App\Enums\OrderStatus;
use App\Models\Booking;
use App\Models\CommissionSlab;
use App\Models\Order;
use App\Support\IstDate;
use App\Support\OrderNumber;
use Tests\Smoke\Concerns\PaysOnline;

/**
 * One completed ₹499 booking (₹50 visit fee) on the Service 15% slab, which
 * owes ₹74.85, and a delivered order beside it. Needs BuildsAServiceProvider
 * and SetsBookingRules.
 */
trait RecordsMoney
{
    use PaysOnline;

    private function serviceSlab(): CommissionSlab
    {
        return CommissionSlab::query()->create([
            'name' => 'Service default', 'business_type' => BusinessType::Service->value, 'rate_bps' => 1500,
            'effective_from' => IstDate::today(), 'is_active' => true,
        ]);
    }

    private function pricedBooking(string $time = '09:00'): Booking
    {
        $this->basic->forceFill(['price_paise' => 49900])->save();
        $this->service->forceFill(['visit_fee_paise' => 5000])->save();

        return $this->confirmedBooking($time);
    }

    /** Paid to the provider in cash after the service. */
    private function completedBooking(string $time = '09:00'): Booking
    {
        return $this->completeOnItsDay($this->pricedBooking($time));
    }

    /** The same booking, but ZooneOne took the money online. */
    private function completedOnlineBooking(string $time = '09:00'): Booking
    {
        return $this->completeOnItsDay($this->paidOnline($this->pricedBooking($time)));
    }

    private function completeOnItsDay(Booking $booking): Booking
    {
        return app(CompleteBookingAction::class)->handle(app(StartBookingAction::class)->handle($this->onItsDay($booking)));
    }

    /** A delivered order paid online, its earning in the store's wallet. */
    private function deliveredOnlineSale(): Order
    {
        $order = $this->paidOnline($this->orderWithStatus(OrderStatus::Delivered));
        app(RecordOrderDeliveryAction::class)->handle($order);

        return $order;
    }

    /** ₹7,250 of goods at 10%, with a ₹30 delivery fee. */
    private function orderWithStatus(OrderStatus $status): Order
    {
        $order = Order::query()->create([
            'order_number' => OrderNumber::generate(),
            'customer_id' => $this->customer->id,
            'seller_id' => $this->store->id,
            'delivery_type' => DeliveryType::Seller->value,
            'items_total_paise' => 725000, 'delivery_fee_paise' => 3000, 'grand_total_paise' => 728000,
            'commission_total_paise' => 72500, 'seller_payout_paise' => 655500,
        ]);
        $order->forceFill(['status' => $status->value, 'placed_at' => now(), 'delivered_at' => now()])->save();

        return $order;
    }
}
