<?php

declare(strict_types=1);

namespace Tests\Smoke\TableBooking;

use App\Actions\TableBooking\UpdateTableSlotAction;
use App\Enums\TableBookingStatus;
use App\Models\TableBooking;
use App\Models\TableBookingSlot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Customer\Shell\SignIn\ContinueHeldBooking;
use Modules\Customer\Shell\SignIn\PendingBooking;
use Modules\Customer\TableBooking\Livewire\BookTable;
use Tests\TestCase;

/**
 * The customer's form offers only what the chosen time's slot was ticked
 * for: one option is no choice and charges right, both is the choice, a
 * tampered option is refused, and a held choice is checked after sign-in.
 *
 *   php artisan test --filter=TableSlotOptionsBookingSmokeTest
 */
final class TableSlotOptionsBookingSmokeTest extends TestCase
{
    use HoldsATableAsGuest, OffersSlotOptions, PaysForTables, RefreshDatabase, SetsUpARestaurant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpRestaurant();
        $this->useSimulatedGateway();
        $this->makeOptionSlots();
        $this->charge('T1', 100);
        $this->diner->forceFill(['phone' => '9811122233'])->save();
    }

    public function test_a_table_only_time_shows_no_choice_and_asks_the_table_charge(): void
    {
        Livewire::actingAs($this->diner)->test(BookTable::class, ['id' => $this->store->id])
            ->set('date', self::SUNDAY)->assertSee('What would you like?')
            ->call('pickTime', '12:00')->set('table', (string) $this->tables['T1']->id)->assertSet('order', 'table')
            ->assertDontSee(['What would you like?', 'Table + order food now', 'Dishes'])
            ->assertSee(['Your booking', 'Table only', 'The restaurant offers only this at this time.'])
            ->assertSee(['Table booking charge', '₹100.00', 'Continue to payment'])
            ->call('book')->assertHasNoErrors();

        $booking = TableBooking::query()->sole();
        $this->assertSame([10000, false, TableBookingStatus::PendingPayment], [$booking->total_paise, $booking->with_food, $booking->status]);
    }

    public function test_a_food_only_time_shows_the_dishes_and_no_table_charge(): void
    {
        $paneer = $this->dish('Paneer Tikka', 250);

        Livewire::actingAs($this->diner)->test(BookTable::class, ['id' => $this->store->id])
            ->set('date', self::SUNDAY)->call('pickTime', '14:00')->set('table', (string) $this->tables['T1']->id)->assertSet('order', 'food')
            ->assertDontSee(['What would you like?', 'Table booking charge', '₹100.00'])
            ->assertSee(['Your booking', 'Table + order food now', 'Paneer Tikka', 'No table charge'])
            ->call('book')->assertHasErrors('dishes')
            ->call('addPlate', $paneer->id)->assertSee('₹250.00')->call('book')->assertHasNoErrors();

        $booking = TableBooking::query()->sole();
        $this->assertSame([25000, true], [$booking->total_paise, $booking->with_food], 'The food only: no ₹100 table charge.');
    }

    public function test_a_time_with_both_shows_the_choice_and_keeps_the_customers_pick(): void
    {
        $form = Livewire::actingAs($this->diner)->test(BookTable::class, ['id' => $this->store->id])
            ->set('date', self::SUNDAY)->set('order', 'food')->call('pickTime', '19:00')->set('table', (string) $this->tables['T1']->id)->assertSet('order', 'food')
            ->assertSee(['What would you like?', 'Table only', 'Table + order food now', 'Dishes'])->assertDontSee('Your booking');

        // A food-only time, then one with both: the one option applied stays chosen.
        $form->call('pickTime', '12:00')->assertSet('order', 'table')->call('pickTime', '19:00')->assertSet('order', 'table')
            ->assertSee(['Table booking charge', '₹100.00']);
    }

    public function test_a_tampered_option_is_refused_and_the_form_shows_what_the_time_offers(): void
    {
        $paneer = $this->dish('Paneer Tikka', 250);

        Livewire::actingAs($this->diner)->test(BookTable::class, ['id' => $this->store->id])
            ->set('date', self::SUNDAY)->call('pickTime', '12:00')->set('table', (string) $this->tables['T1']->id)
            ->set('order', 'food')->set('plates', [$paneer->id => 1])->call('book')
            ->assertHasErrors('order')->assertSet('order', 'table')
            ->assertSee('At 12:00 PM the restaurant takes only “Table only” bookings. Choose that, or another time.')
            ->assertDispatched('crud-focus-invalid', field: 'order');
        $this->assertSame(0, TableBooking::query()->count());

        // A guest's Book is refused the same way, before any hold.
        auth()->logout();
        Livewire::test(BookTable::class, ['id' => $this->store->id])
            ->set('date', self::SUNDAY)->call('pickTime', '14:00')->set('table', (string) $this->tables['T1']->id)->set('order', 'table')->call('book')
            ->assertHasErrors('order')->assertSet('order', 'food')->assertNoRedirect();
        $this->assertFalse(app(PendingBooking::class)->isWaiting());
    }

    public function test_a_held_choice_the_slot_no_longer_offers_is_changed_and_the_customer_told(): void
    {
        $paneer = $this->dish('Paneer Tikka', 250);
        $this->guestBooks(plates: [$paneer->id => 2]);
        $tuesday = TableBookingSlot::query()->whereNull('slot_date')->where('weekday', 2)->where('starts_at', '19:00:00')->sole();
        app(UpdateTableSlotAction::class)->handle($this->store->id, $tuesday->id, $this->at('2026-12-22'), false, '19:00', '2', ['table']);

        $this->signInWithEmail()->assertRedirect($this->formUrl());

        $changed = 'At 07:00 PM the restaurant takes only “Table only” bookings. Your choice was changed to that; please check it before you book.';
        $this->assertTrue($this->notice()['failed']);
        $this->assertSame(ContinueHeldBooking::KEPT.' '.$changed, $this->notice()['message']);
        $this->keptForm()->assertSet('time', '19:00')->assertSet('order', 'table')->assertHasErrors('order')
            ->assertSee([$changed, 'Table booking charge', '₹100.00'])->assertDontSee('Paneer Tikka')
            ->call('book')->assertHasNoErrors();
        $this->assertSame([10000, false], [TableBooking::query()->sole()->total_paise, TableBooking::query()->sole()->with_food]);
    }

    public function test_a_held_choice_still_offered_is_kept_as_it_was(): void
    {
        $paneer = $this->dish('Paneer Tikka', 250);
        $this->guestBooks(date: self::SUNDAY, time: '14:00', plates: [$paneer->id => 1]);

        $this->signInWithEmail()->assertRedirect($this->formUrl());

        $this->assertSame(ContinueHeldBooking::KEPT, $this->notice()['message']);
        $this->keptForm()->assertSet('order', 'food')->assertSet('plates', [$paneer->id => 1])->assertHasNoErrors()
            ->call('book')->assertHasNoErrors();
        $this->assertTrue(TableBooking::query()->sole()->with_food);
    }
}
