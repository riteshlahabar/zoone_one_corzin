<?php

declare(strict_types=1);

namespace Tests\Smoke\TableBooking;

use App\Actions\Cart\AddToCartAction;
use App\Enums\TableBookingStatus;
use App\Models\CartLine;
use App\Models\DiningTable;
use App\Models\Payment;
use App\Models\TableBooking;
use App\Payment\Gateways\SimulatedGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Customer\Checkout\Livewire\PayPage;
use Modules\Customer\TableBooking\Livewire\BookTable;
use Modules\Customer\TableBooking\Livewire\TableBookingPage;
use Modules\Seller\TableBooking\Livewire\DiningTableForm;
use Modules\Seller\TableBooking\Livewire\DiningTableList;
use Modules\Seller\TableBooking\Livewire\TableBookingDetail as SellerDetail;
use Modules\Seller\TableBooking\Livewire\TableBookingQueue;
use Tests\TestCase;

/**
 * The booking charge on the Tables screen, the customer's "Table only" /
 * "Table + order food now" form, the basket's "Book a table" and what the
 * restaurant then reads.
 *
 *   php artisan test --filter=TableBookingFoodScreensSmokeTest
 */
final class TableBookingFoodScreensSmokeTest extends TestCase
{
    use PaysForTables, RefreshDatabase, SetsUpARestaurant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpRestaurant();
        $this->useSimulatedGateway();
    }

    public function test_the_seller_types_each_tables_booking_charge(): void
    {
        $form = Livewire::actingAs($this->owner)->test(DiningTableForm::class)
            ->assertSee(['Booking charge', 'Enter 0 for free'])
            ->set('form.name', 'T9')->set('form.seats', '2')->set('form.area', 'indoor')
            ->call('submit')->assertHasErrors('form.booking_charge_rupees')->assertSee('Enter 0 for a free table');

        foreach (['-5' => 'cannot be negative', '0.50' => '₹1 or more', '12.345' => 'at most 2 decimals', 'abc' => 'must be a number', '100001' => 'cannot be more than'] as $typed => $words) {
            $form->set('form.booking_charge_rupees', $typed)->call('submit')->assertHasErrors('form.booking_charge_rupees')->assertSee($words);
        }

        $form->set('form.booking_charge_rupees', '100')->call('submit')->assertHasNoErrors();
        $table = DiningTable::query()->where('name', 'T9')->sole();
        $this->assertSame(10000, $table->booking_charge_paise);
        Livewire::test(DiningTableForm::class, ['id' => $table->id])->assertSet('form.booking_charge_rupees', '100.00')
            ->set('form.booking_charge_rupees', '0')->call('submit')->assertHasNoErrors();
        $this->assertSame(0, $table->refresh()->booking_charge_paise, '0 = free.');
        Livewire::test(DiningTableList::class)->assertSee(['Booking charge', '₹0.00']);
    }

    public function test_table_only_shows_the_charge_and_goes_to_payment(): void
    {
        $this->charge('T1', 100);
        $form = Livewire::actingAs($this->diner)->test(BookTable::class, ['id' => $this->store->id])->set('contactPhone', '9811122233')
            ->assertSet('order', 'table')->assertSee(['Table only', 'Table + order food now'])
            ->set('date', '2026-12-22')->call('pickTime', '19:00')
            ->assertSee(['Table booking charge', '₹100.00', 'Continue to payment'])
            ->call('book')->assertHasNoErrors();

        $booking = TableBooking::query()->sole();
        $form->assertRedirect(route('customer.pay', ['reference' => $booking->reference]));
        $this->get(route('customer.pay', ['reference' => $booking->reference]))->assertOk()
            ->assertSeeText(['Table booking '.$booking->reference, 'Table only – booking charge', '₹100.00']);
        Livewire::test(TableBookingPage::class, ['id' => $booking->id])->assertSee(['Awaiting payment', 'Pay ₹100.00']);

        Livewire::test(PayPage::class, ['reference' => $booking->reference])->call('pay')->assertDispatched('zo-pay-open');
        $orderId = (string) Payment::query()->where('table_booking_id', $booking->id)->sole()->gateway_order_id;
        $paid = SimulatedGateway::paymentFor($orderId);
        Livewire::test(PayPage::class, ['reference' => $booking->reference])
            ->call('confirm', $orderId, $paid['payment_id'], $paid['signature'])
            ->assertRedirect(route('customer.table.show', ['id' => $booking->id]));
        $this->assertSame(TableBookingStatus::Requested, $booking->refresh()->status);
    }

    public function test_a_free_table_is_sent_straight_to_the_restaurant(): void
    {
        Livewire::actingAs($this->diner)->test(BookTable::class, ['id' => $this->store->id])->set('contactPhone', '9811122233')
            ->set('date', '2026-12-22')->call('pickTime', '19:00')
            ->assertSee(['free to book', 'Send request'])->call('book')
            ->assertRedirect(route('customer.table.show', ['id' => TableBooking::query()->sole()->id]));
    }

    public function test_food_needs_a_dish_and_its_prices_come_from_the_server(): void
    {
        $this->charge('T1', 100);
        $paneer = $this->dish('Paneer Tikka', 250);
        $other = $this->dish('Elsewhere Thali', 1, store: $this->otherRestaurant());

        $form = Livewire::actingAs($this->diner)->test(BookTable::class, ['id' => $this->store->id])->set('contactPhone', '9811122233')
            ->set('order', 'food')->assertSee(['Paneer Tikka · 1 plate', '₹250.00'])->assertDontSee('Elsewhere Thali')
            ->set('date', '2026-12-22')->call('pickTime', '19:00')
            ->call('book')->assertHasErrors('dishes')->assertSee('Add at least one dish')
            ->call('addPlate', $paneer->id)->call('addPlate', $paneer->id)->call('addPlate', $other->id)
            ->assertSet('plates', [$paneer->id => 2])->assertSee(['₹500.00', 'No table charge'])
            ->set('plates', [$paneer->id => 1, $other->id => 5])->call('book')->assertHasErrors('dishes')
            ->assertSee('not on this restaurant');
        $this->assertSame(0, TableBooking::query()->count(), 'A tampered list books nothing.');

        $form->set('plates', [$paneer->id => 2])->call('removePlate', $paneer->id)->call('book')->assertHasNoErrors();
        $booking = TableBooking::query()->sole();
        $this->assertSame([25000, true], [$booking->total_paise, $booking->with_food], 'The food only: no ₹100 table charge.');
    }

    public function test_the_basket_button_fills_the_dishes_and_they_leave_the_basket_once_paid(): void
    {
        $paneer = $this->dish('Paneer Tikka', 250);
        $naan = $this->dish('Butter Naan', 60);
        $kulfi = $this->dish('Kulfi', 90);
        foreach ([[$paneer, 2], [$naan, 4], [$kulfi, 1]] as [$item, $count]) {
            app(AddToCartAction::class)->handle($this->diner, $item, $count);
        }
        CartLine::query()->where('item_id', $kulfi->id)->update(['selected' => false]);

        $this->actingAs($this->diner)->get(route('customer.cart'))->assertOk()
            ->assertSee(route('customer.table.book', ['id' => $this->store->id, 'food' => 'cart']), false);
        $this->get(route('customer.store', ['id' => $this->store->id]))->assertSeeText('Book a table with my basket');

        Livewire::withQueryParams(['food' => 'cart'])->test(BookTable::class, ['id' => $this->store->id])->set('contactPhone', '9811122233')
            ->assertSet('order', 'food')->assertSet('plates', [$paneer->id => 2, $naan->id => 4])
            ->call('removePlate', $naan->id)
            ->set('date', '2026-12-22')->call('pickTime', '19:00')->call('book')->assertHasNoErrors();

        $booking = TableBooking::query()->sole();
        $this->assertSame(68000, $booking->total_paise, '2 × ₹250 + 3 × ₹60.');
        $this->assertSame(3, CartLine::query()->count(), 'Unpaid: the basket is unchanged.');

        $this->pay($booking);
        $this->assertEqualsCanonicalizing([$kulfi->id], CartLine::query()->pluck('item_id')->all(), 'Paid dishes left; the unticked one stays.');
    }

    public function test_the_restaurant_reads_what_was_paid_and_the_dishes(): void
    {
        $paneer = $this->dish('Paneer Tikka', 250);
        $food = $this->pay($this->bookWithFood('2026-12-22 19:00', [$paneer->id => 2]));
        $this->charge('T1', 100);
        $table = $this->pay($this->book('2026-12-22 20:30'));
        $unpaid = $this->book('2026-12-22 12:00');

        Livewire::actingAs($this->owner)->test(TableBookingQueue::class)
            ->assertSee(['Table + food – ₹500.00 food paid', 'Table only – ₹100.00 charge paid'])->assertDontSee($unpaid->reference);
        Livewire::test(SellerDetail::class, ['id' => $food->id])
            ->assertSee(['Table + food – ₹500.00 food paid', 'Paneer Tikka · 1 plate × 2', 'Food total']);
        Livewire::test(SellerDetail::class, ['id' => $table->id])->assertSee('Table only – ₹100.00 charge paid');
        $this->get(route('seller.table-booking.show', ['id' => $unpaid->id]))->assertNotFound();
    }
}
