<?php

declare(strict_types=1);

namespace Tests\Smoke\TableBooking;

use App\Actions\Payment\ConfirmCheckoutPaymentAction;
use App\Actions\Payment\StartCheckoutPaymentAction;
use App\Actions\TableBooking\Data\PlaceTableBookingData;
use App\Actions\TableBooking\PlaceTableBookingAction;
use App\Models\Category;
use App\Models\Item;
use App\Models\Seller;
use App\Models\TableBooking;
use App\Models\User;
use App\Payment\Contracts\PaymentGateway;
use App\Payment\Data\GatewayCallback;
use App\Payment\Gateways\SimulatedGateway;

/** Charges, dishes and the simulated gateway for table bookings. Needs SetsUpARestaurant. */
trait PaysForTables
{
    private function useSimulatedGateway(): void
    {
        config(['payment.driver' => SimulatedGateway::KEY]);
        $this->app->forgetInstance(PaymentGateway::class);
    }

    private function charge(string $table, int $rupees): void
    {
        $this->tables[$table]->forceFill(['booking_charge_paise' => $rupees * 100])->save();
    }

    /** @param  array<string, mixed>  $change */
    private function dish(string $name, int $rupees, array $change = [], ?Seller $store = null): Item
    {
        $store ??= $this->store;
        $shelf = Category::query()->firstOrCreate(
            ['slug' => 'dishes-'.$store->id],
            ['parent_id' => $store->category_id, 'business_type' => $store->category->business_type, 'name' => 'Dishes', 'sort_order' => 0, 'is_active' => true],
        );
        $item = new Item([
            'seller_id' => $store->id, 'category_id' => $shelf->id, 'name' => $name, 'slug' => str($name)->slug()->value().'-'.$store->id,
            'is_in_stock' => true, 'unit_label' => '1 plate', 'price_paise' => $rupees * 100,
        ]);
        $item->forceFill(['status' => 'published', ...$change])->save();

        return $item;
    }

    /** Another store, only so that its dish is not on this menu. */
    private function otherRestaurant(): Seller
    {
        return Seller::query()->create([
            'user_id' => $this->person('Rival')->id, 'category_id' => $this->store->category_id,
            'store_name' => 'Rival Kitchen', 'slug' => 'rival-kitchen', 'phone' => '9900110033',
            'address_line' => '2 Test Road', 'city' => 'Pune', 'state' => 'Maharashtra', 'pincode' => '411001',
            'lat' => '18.52', 'lng' => '73.85', 'zone_radius_km' => '5.00', 'delivery_type' => 'seller',
        ]);
    }

    /**
     * @param  array<int, int>  $plates  item id => plates
     * @param  list<int>  $fromCart
     */
    private function bookWithFood(string $when, array $plates, int $guests = 2, ?User $diner = null, array $fromCart = []): TableBooking
    {
        return app(PlaceTableBookingAction::class)->handle(new PlaceTableBookingData(
            ($diner ?? $this->diner)->id, $this->store->id, $this->at($when), $guests, $this->tableFor($when, $guests), 'Asha', '9811122233', null, true, $plates, $fromCart,
        ));
    }

    /** Opens the gateway order and returns its id, as the Pay button does. */
    private function startPayment(TableBooking $booking): string
    {
        return (string) app(StartCheckoutPaymentAction::class)->forTableBooking($booking->refresh())->first()->gateway_order_id;
    }

    private function pay(TableBooking $booking, ?string $gatewayOrderId = null): TableBooking
    {
        $orderId = $gatewayOrderId ?? $this->startPayment($booking);
        $paid = SimulatedGateway::paymentFor($orderId);
        app(ConfirmCheckoutPaymentAction::class)->fromCheckout(new GatewayCallback($orderId, $paid['payment_id'], $paid['signature']));

        return $booking->refresh();
    }
}
