<?php

declare(strict_types=1);

namespace Tests\Smoke\TableBooking;

use App\Actions\TableBooking\ChangeTableBookingTimeAction;
use App\Actions\TableBooking\CreateTableSlotsAction;
use App\Actions\TableBooking\UpdateTableSlotAction;
use App\Models\TableBooking;
use App\Models\TableBookingSlot;
use App\TableBooking\TableSlotOptions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Modules\Customer\TableBooking\Livewire\BookTable;
use Modules\Seller\TableBooking\Livewire\TableBookingSetup;
use Tests\TestCase;

/**
 * The seller's ticks per table slot (Table only, Table + order food now),
 * the server refusing what a slot does not offer, and slots made before
 * the ticks offering both.
 *
 *   php artisan test --filter=TableSlotOptionsSmokeTest
 */
final class TableSlotOptionsSmokeTest extends TestCase
{
    use OffersSlotOptions, PaysForTables, RefreshDatabase, SetsUpARestaurant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpRestaurant();
        $this->useSimulatedGateway();
    }

    public function test_the_seller_ticks_what_a_new_slot_offers_and_none_is_refused(): void
    {
        $screen = Livewire::actingAs($this->owner)->test(TableBookingSetup::class)
            ->assertSet('form.options', ['table', 'food'])
            ->assertSeeHtml('Customers can book <span class="text-danger">*</span>')
            ->assertSee(['Table only', 'Table + order food now'])
            ->set('form.weekly', false)->set('form.from', self::SUNDAY)->set('form.to', self::SUNDAY)->set('form.days', [7])
            ->set('form.from_time', '12:00')->set('form.to_time', '13:00')->set('form.breaks', [])
            ->set('form.options', [])->call('create')
            ->assertHasErrors(['form.options'])->assertSee(TableSlotOptions::NONE_TICKED)
            ->assertDispatched('crud-focus-invalid', field: 'form.options')
            ->set('form.options', ['wifi'])->call('create')->assertHasErrors(['form.options']);
        $this->assertSame(0, TableBookingSlot::query()->where('slot_date', self::SUNDAY)->count(), 'Nothing ticked makes nothing.');

        $screen->set('form.options', ['table'])->call('create')->assertHasNoErrors()
            ->assertSee(['12:00 PM – 01:00 PM', 'Table only'])->assertDontSee('Table only · Table + order food now');
        $slot = TableBookingSlot::query()->where('slot_date', self::SUNDAY)->sole();
        $this->assertSame([true, false], [$slot->allows_table_only, $slot->allows_food_now]);

        $screen->call('ask', 'edit', $slot->id)->assertSet('editOptions', ['table'])
            ->set('editOptions', [])->call('applyTask')->assertHasErrors('task.options')->assertSee(TableSlotOptions::NONE_TICKED)
            ->assertDispatched('crud-focus-invalid', field: 'task.options')
            ->set('editOptions', ['food'])->call('applyTask')->assertHasNoErrors()->assertSee('Slot saved.');
        $this->assertSame(['food'], $slot->refresh()->bookingOptions());
    }

    public function test_one_date_of_a_weekly_slot_gets_its_own_ticks(): void
    {
        $weekly = TableBookingSlot::query()->whereNull('slot_date')->where('weekday', 2)->where('starts_at', '19:00:00')->sole();

        app(UpdateTableSlotAction::class)->handle($this->store->id, $weekly->id, $this->at('2026-12-22'), false, '19:00', '2', ['table']);
        $this->refusesOption('options', fn () => app(UpdateTableSlotAction::class)->handle($this->store->id, $weekly->id, $this->at('2026-12-29'), true, '19:00', '2', []), TableSlotOptions::NONE_TICKED);

        $dated = TableBookingSlot::query()->where('replaces_slot_id', $weekly->id)->sole();
        $this->assertSame(['table'], $dated->bookingOptions());
        $this->assertSame(['table', 'food'], $weekly->refresh()->bookingOptions(), 'Every other Tuesday keeps both.');

        // Saving the time or tables alone keeps the ticks.
        app(UpdateTableSlotAction::class)->handle($this->store->id, $dated->id, $this->at('2026-12-22'), false, '19:00', '1');
        $this->assertSame([1, ['table']], [$dated->refresh()->tables, $dated->bookingOptions()]);
    }

    public function test_the_server_refuses_an_option_the_slot_does_not_offer(): void
    {
        $this->makeOptionSlots();
        $paneer = $this->dish('Paneer Tikka', 250);

        $this->refusesOption('order', fn () => $this->bookWithFood(self::SUNDAY.' 12:00', [$paneer->id => 1]),
            'At 12:00 PM the restaurant takes only “Table only” bookings. Choose that, or another time.');
        $this->refusesOption('order', fn () => $this->book(self::SUNDAY.' 14:00'),
            'At 02:00 PM the restaurant takes only “Table + order food now” bookings.');
        $this->assertSame(0, TableBooking::query()->count(), 'A refused option books nothing.');

        $this->assertFalse($this->book(self::SUNDAY.' 12:00')->with_food);
        $this->assertTrue($this->bookWithFood(self::SUNDAY.' 14:00', [$paneer->id => 1])->with_food);
        $both = $this->book(self::SUNDAY.' 19:00');

        // A table-only booking cannot be moved into a food-only time.
        $this->refusesOption('time', fn () => app(ChangeTableBookingTimeAction::class)->handle($both, $this->at(self::SUNDAY.' 14:00')),
            'takes only “Table + order food now” bookings. Choose another time.');
        $this->assertTrue($both->refresh()->starts_at->equalTo($this->at(self::SUNDAY.' 19:00')), 'Not moved.');
    }

    public function test_slots_made_before_the_ticks_offer_both(): void
    {
        $before = TableBookingSlot::query()->count();
        $migration = require database_path('migrations/2026_12_22_900002_add_booking_options_to_table_booking_slots.php');
        $migration->down();
        $this->assertFalse(Schema::hasColumn('table_booking_slots', 'allows_table_only'));
        $this->assertFalse(Schema::hasColumn('table_booking_slots', 'allows_food_now'));
        DB::table('table_booking_slots')->insert([
            'seller_id' => $this->store->id, 'weekday' => 7, 'slot_date' => self::SUNDAY, 'starts_at' => '12:00:00',
            'duration_minutes' => 60, 'tables' => 2, 'is_active' => true, 'is_removed' => false,
        ]);

        $migration->up();

        $this->assertSame($before + 1, TableBookingSlot::query()->count());
        TableBookingSlot::query()->each(fn (TableBookingSlot $slot) => $this->assertSame(['table', 'food'], $slot->bookingOptions()));
        $this->assertSame(['table', 'food'], (new TableBookingSlot)->bookingOptions(), 'A new row offers both too.');

        Livewire::actingAs($this->diner)->test(BookTable::class, ['id' => $this->store->id])
            ->set('date', self::SUNDAY)->call('pickTime', '12:00')
            ->assertSee(['What would you like?', 'Table only', 'Table + order food now']);
    }

    public function test_a_plan_without_ticks_is_refused_by_the_action(): void
    {
        $this->refusesOption('options', fn () => app(CreateTableSlotsAction::class)->handle($this->store->id, $this->slotForm([
            'from' => self::SUNDAY, 'to' => self::SUNDAY, 'weekly' => false, 'days' => [7], 'breaks' => [],
            'from_time' => '12:00', 'to_time' => '13:00', 'options' => null,
        ])), TableSlotOptions::NONE_TICKED);
    }
}
