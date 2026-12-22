<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\BookingStatus;
use App\Enums\BusinessType;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\Order;
use App\Models\Seller;
use App\Models\User;
use App\Support\IstDate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Seller\Shell\Livewire\LiveCounts;
use Modules\Seller\Shell\SellerMenu;
use Tests\Smoke\Concerns\BuildsASellerStore;
use Tests\TestCase;

/**
 * The seller sidebar, dashboard and catalog wording per business type: a food
 * store has a Food Menu without a stock count, a service store has bookings
 * where the others have orders.
 *
 *   php artisan test --filter=SellerPanelByTypeSmokeTest
 */
final class SellerPanelByTypeSmokeTest extends TestCase
{
    use BuildsASellerStore, RefreshDatabase;

    public function test_a_food_store_has_a_food_menu_with_no_stock_count(): void
    {
        $this->buildApprovedStore('type-food', BusinessType::Food);
        $this->actingAs($this->owner);

        $this->assertSame(['Orders', 'Table Bookings', 'Food Menu'], $this->sellingGroups());

        $this->get(route('seller.dashboard'))->assertOk()
            ->assertSeeText(['Add dish', 'Incoming orders', 'Price & availability', 'Store timings', 'Recent orders'])
            ->assertDontSeeText('Low / out of stock');
        $this->get(route('seller.item.index'))->assertOk()
            ->assertSeeText(['All dishes', 'Add dish', 'Your food menu is empty'])->assertDontSeeText('Add item');
        $this->get(route('seller.item.create'))->assertOk()->assertSeeText(['Add dish', 'Dish name']);
        $this->get(route('seller.item.stock'))->assertOk()
            ->assertSeeText(['Price & availability', 'Available'])->assertDontSeeText(['Qty', 'In stock']);
    }

    public function test_a_service_store_sees_bookings_and_a_shop_location(): void
    {
        $this->buildApprovedStore('type-service', BusinessType::Service);
        $this->actingAs($this->owner);

        $this->assertSame(['Bookings', 'Services'], $this->sellingGroups());

        $this->get(route('seller.dashboard'))->assertOk()
            ->assertSeeText(['Add service', 'New bookings', 'Time slots', 'Store timings', "Today's bookings", 'Recent bookings'])
            ->assertDontSeeText(['Low / out of stock', 'Recent orders', 'Minimum order', 'Incoming orders']);
        $this->get(route('seller.store.profile'))->assertOk()
            ->assertSeeText('Shop location')->assertDontSeeText(['Delivery zone', 'Delivery Areas', 'How does the customer get the order?']);
        $this->get(route('seller.store.coverage'))->assertOk()
            ->assertSeeText('Save Service Areas')->assertDontSeeText('Delivery Areas');
    }

    public function test_a_service_store_with_a_past_order_still_reaches_its_orders(): void
    {
        $this->buildApprovedStore('type-moved', BusinessType::Service);
        $this->actingAs($this->owner);

        $this->orderFor($this->rival());
        $this->assertNotContains('Orders', $this->sellingGroups(), 'Another store’s order does not count.');

        $this->orderFor($this->store);
        $this->assertSame(['Orders', 'Bookings', 'Services'], $this->sellingGroups());
        $this->get(route('seller.order.completed'))->assertOk();
    }

    public function test_booking_tiles_count_this_store_only(): void
    {
        $this->buildApprovedStore('type-counts', BusinessType::Service);
        $rival = $this->rival();
        $today = IstDate::today()->setTime(11, 0);

        $waiting = $this->bookingFor($this->store, BookingStatus::AwaitingProvider, $today->addDay());
        $this->bookingFor($this->store, BookingStatus::Confirmed, $today);
        $this->bookingFor($this->store, BookingStatus::InProgress, $today);
        $this->bookingFor($this->store, BookingStatus::Cancelled, $today);
        $unpaid = $this->bookingFor($this->store, BookingStatus::PendingPayment, $today);
        $foreign = $this->bookingFor($rival, BookingStatus::AwaitingProvider, $today);

        Livewire::actingAs($this->owner)->test(LiveCounts::class)
            ->assertViewHas('waiting', 1)->assertViewHas('inProgress', 2)->assertViewHas('todayBookings', 2);

        $this->get(route('seller.dashboard'))->assertOk()->assertSeeText($waiting->reference)
            ->assertDontSeeText([$foreign->reference, $unpaid->reference]);
    }

    /** @return list<string> the groups under the Selling heading */
    private function sellingGroups(): array
    {
        $menu = app(SellerMenu::class)->for($this->store->fresh(), mayTrade: true);
        $groups = [];
        $inside = false;

        foreach ($menu as $item) {
            if (isset($item['heading'])) {
                $inside = $item['heading'] === 'Selling';
            } elseif ($inside) {
                $groups[] = $item['label'];
            }
        }

        return $groups;
    }

    private function rival(): Seller
    {
        $owner = $this->person('rival', UserRole::Seller);
        $rival = $this->store->replicate(['seller_account_id']);
        $rival->forceFill(['user_id' => $owner->id, 'store_name' => 'Rival Store', 'slug' => 'rival-store'])->save();

        return $rival;
    }

    private function orderFor(Seller $store): Order
    {
        $order = new Order;
        $order->forceFill([
            'order_number' => 'TYPE-'.$store->id, 'customer_id' => $this->person('buyer', UserRole::Customer)->id,
            'seller_id' => $store->id, 'status' => 'delivered', 'delivery_type' => 'seller',
            'items_total_paise' => 10000, 'grand_total_paise' => 10000,
            'placed_at' => IstDate::now()->subMonth(), 'delivered_at' => IstDate::now()->subMonth(),
        ])->save();

        return $order;
    }

    private function bookingFor(Seller $store, BookingStatus $status, \DateTimeInterface $startsAt): Booking
    {
        $service = $store->items()->firstOrCreate(['slug' => 'cleaning-'.$store->id], [
            'category_id' => $this->marketplaceCategory->id, 'kind' => 'service', 'name' => 'Cleaning',
            'unit_label' => 'service', 'price_paise' => 50000,
        ]);
        $booking = new Booking;
        $booking->forceFill([
            'reference' => 'BK-'.$store->id.'-'.$status->value, 'customer_id' => $this->person('buyer', UserRole::Customer)->id,
            'seller_id' => $store->id, 'service_item_id' => $service->id, 'package_item_id' => $service->id, 'location' => 'at_customer',
            'contact_phone' => '9811122233', 'starts_at' => $startsAt, 'ends_at' => $startsAt,
            'service_name' => 'Cleaning', 'package_name' => 'Basic', 'duration_min_minutes' => 60, 'duration_max_minutes' => 60,
            'price_paise' => 50000, 'visit_fee_paise' => 0, 'total_paise' => 50000, 'status' => $status->value,
        ])->save();

        return $booking;
    }

    private function person(string $name, UserRole $role): User
    {
        return User::query()->firstOrCreate(['email' => "type-{$name}@zooneone.test"], [
            'name' => ucfirst($name), 'password' => 'password', 'role' => $role, 'is_active' => true,
        ]);
    }
}
