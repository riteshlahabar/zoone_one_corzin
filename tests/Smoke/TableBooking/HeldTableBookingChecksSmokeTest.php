<?php

declare(strict_types=1);

namespace Tests\Smoke\TableBooking;

use App\Actions\TableBooking\AddTableBookingClosureAction;
use App\Models\CartLine;
use App\Models\TableBooking;
use App\TableBooking\TableAvailability;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Customer\Shell\SignIn\ContinueHeldBooking;
use Modules\Customer\Shell\SignIn\PendingBooking;
use Modules\Customer\Shell\SignIn\PendingPurchase;
use Modules\Customer\Shell\SignIn\ReturnAfterSignIn;
use Tests\TestCase;

/**
 * What the held table choices meet after sign-in: a time gone, a dish gone,
 * a new price, a restaurant gone, 45 minutes, signing out, a newer errand,
 * and another customer's booking.
 *
 *   php artisan test --filter=HeldTableBookingChecksSmokeTest
 */
final class HeldTableBookingChecksSmokeTest extends TestCase
{
    use HoldsATableAsGuest;
    use PaysForTables;
    use RefreshDatabase;
    use SetsUpARestaurant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpRestaurant();
        $this->useSimulatedGateway();
        $this->diner->forceFill(['phone' => '9811122233'])->save();
    }

    public function test_a_full_slot_keeps_the_rest_and_asks_for_another_time(): void
    {
        $this->guestBooks(plates: [$this->dish('Paneer Tikka', 250)->id => 2]);
        $this->book('2026-12-22 19:00', 2, $this->person('Ravi'));
        $this->book('2026-12-22 19:00', 2, $this->person('Meena'));

        $this->signInWithEmail()->assertRedirect($this->formUrl());

        $this->assertTrue($this->notice()['failed']);
        $this->assertSame(ContinueHeldBooking::KEPT.' '.TableAvailability::TAKEN, $this->notice()['message']);
        $this->keptForm()->assertSet('time', '')->assertSet('date', '2026-12-22')->assertSet('order', 'food')
            ->assertHasErrors(['time'])->assertSee([TableAvailability::TAKEN, '08:30 PM'])
            ->call('pickTime', '20:30')->call('book')->assertHasNoErrors();
        $this->assertSame(3, TableBooking::query()->count());
    }

    public function test_a_closed_day_and_a_past_time_ask_for_another(): void
    {
        $this->guestBooks();
        app(AddTableBookingClosureAction::class)->handle($this->store->id, $this->at('2026-12-22'), null);

        $this->signInWithEmail()->assertRedirect($this->formUrl());

        $closed = 'The restaurant takes no table bookings on 22/12/2026. Please choose another date.';
        $this->assertSame(ContinueHeldBooking::KEPT.' '.$closed, $this->notice()['message']);
        $this->keptForm()->assertSet('time', '')->assertSet('date', '2026-12-22')->assertHasNoErrors()->assertSee($closed);

        $this->signOut();
        $this->travelTo($this->at('2026-12-21 11:30'));
        $this->guestBooks(date: '2026-12-21', time: '12:00');

        $this->signInWithEmailAfter(40)->assertRedirect($this->formUrl());

        $this->assertStringEndsWith(TableAvailability::TAKEN, $this->notice()['message']);
        $this->keptForm()->assertSet('time', '')->assertSet('date', '2026-12-21')->assertHasErrors('time')->assertSee('01:30 PM');
    }

    public function test_a_dish_gone_is_dropped_and_prices_are_read_again(): void
    {
        $paneer = $this->dish('Paneer Tikka', 250);
        $naan = $this->dish('Butter Naan', 60);
        $this->guestBooks(plates: [$paneer->id => 2, $naan->id => 1]);
        $naan->forceFill(['status' => 'draft'])->save();
        $paneer->forceFill(['price_paise' => 30000])->save();

        $this->signInWithEmail()->assertRedirect($this->formUrl());

        $gone = '“Butter Naan · 1 plate” is no longer available, so it was taken off your order.';
        $this->assertSame(ContinueHeldBooking::KEPT.' '.$gone, $this->notice()['message']);
        $this->keptForm()->assertSet('plates', [$paneer->id => 2])->assertHasErrors('dishes')
            ->assertSee([$gone, '₹600.00'])->assertDontSee('₹500.00')
            ->call('book')->assertHasNoErrors();
        $this->assertSame(60000, TableBooking::query()->sole()->total_paise, '2 × the new ₹300.');
    }

    public function test_a_hidden_restaurant_or_table_booking_off_gets_a_message_not_an_error_page(): void
    {
        $this->guestBooks();
        $this->takeBookings(enabled: false);

        $this->signInWithEmail()->assertRedirect(route('customer.store', ['id' => $this->store->id]));

        $this->assertSame("{$this->store->store_name} is not taking table bookings right now.", $this->notice()['message']);
        $this->get(route('customer.store', ['id' => $this->store->id]))->assertOk()->assertSee('is not taking table bookings right now.');

        $this->signOut();
        $this->takeBookings();
        $this->guestBooks();
        $this->store->forceFill(['is_published' => false])->save();

        $this->signInWithEmail()->assertRedirect(route('customer.stores'));

        $this->assertSame('That restaurant is no longer available. Please choose another.', $this->notice()['message']);
        $this->get(route('customer.stores'))->assertOk()->assertSee('That restaurant is no longer available.');
    }

    public function test_after_45_minutes_nothing_is_kept_or_booked(): void
    {
        $this->guestBooks(time: '20:30', guests: '4');

        $this->signInWithEmailAfter(46)->assertRedirect($this->formUrl());

        $this->assertStringContainsString('were not kept', $this->notice()['message']);
        $this->keptForm()->assertSet('time', '')->assertSet('guests', '2')->assertHasNoErrors();
        $this->assertSame(0, TableBooking::query()->count());
    }

    public function test_signing_out_forgets_the_hold(): void
    {
        $this->guestBooks();

        $this->actingAs($this->diner)->post(route('customer.logout'))->assertRedirect(route('customer.home'));

        $this->assertFalse(app(PendingBooking::class)->isWaiting());
        $this->assertNull(app(PendingBooking::class)->take());
    }

    public function test_the_header_sign_in_from_another_page_drops_the_hold(): void
    {
        $this->guestBooks(time: '20:30');
        $this->travel(3)->minutes();

        $this->signInWithEmail(referer: route('customer.home'))->assertRedirect(route('customer.home'));

        $this->assertNull($this->notice());
        $this->keptForm()->assertSet('time', '');
    }

    public function test_the_newest_action_wins(): void
    {
        $paneer = $this->dish('Paneer Tikka', 250);
        // An older purchase is dropped by the table's Book.
        app(ReturnAfterSignIn::class)->remember(route('customer.item', ['id' => $paneer->id]));
        app(PendingPurchase::class)->remember($paneer->id, null, 1, false);
        $this->guestBooks(time: '20:30');
        $this->assertFalse(app(PendingPurchase::class)->isWaiting());

        $this->signInWithEmail()->assertRedirect($this->formUrl());
        $this->keptForm()->assertSet('time', '20:30');
        $this->assertSame(0, CartLine::query()->count());

        // A newer purchase drops the held table.
        $this->signOut();
        $this->guestBooks(time: '22:00');
        app(ReturnAfterSignIn::class)->remember(route('customer.item', ['id' => $paneer->id]));
        app(PendingPurchase::class)->remember($paneer->id, null, 1, false);

        $this->signInWithEmail()->assertRedirect(route('customer.item', ['id' => $paneer->id]));
        $this->assertSame(1, CartLine::query()->count());
        $this->keptForm()->assertSet('time', '');
    }

    public function test_another_customers_data_is_untouched(): void
    {
        $ravi = $this->person('Ravi');
        $theirs = $this->book('2026-12-22 19:00', 2, $ravi);
        $this->guestBooks();

        $this->signInWithEmail()->assertRedirect($this->formUrl());
        $this->keptForm()->assertSet('time', '19:00')->call('book')->assertHasNoErrors();

        $this->assertSame(2, TableBooking::query()->count());
        $mine = TableBooking::query()->where('customer_id', $this->diner->id)->sole();
        $this->assertNotSame($theirs->dining_table_id, $mine->dining_table_id);
        $before = $theirs->only(['customer_id', 'dining_table_id', 'status', 'starts_at', 'contact_name', 'total_paise']);
        $this->assertEquals($before, $theirs->fresh()->only(array_keys($before)));
    }
}
