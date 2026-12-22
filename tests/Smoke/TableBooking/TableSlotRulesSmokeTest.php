<?php

declare(strict_types=1);

namespace Tests\Smoke\TableBooking;

use App\Actions\TableBooking\CreateTableSlotsAction;
use App\Actions\TableBooking\Data\TableSlotPlan;
use App\Actions\TableBooking\DeleteTableSlotAction;
use App\Actions\TableBooking\SetTableSlotActiveAction;
use App\Actions\TableBooking\UpdateTableSlotAction;
use App\Exceptions\TableBookingRefusedException;
use App\Models\TableBookingSlot;
use App\TableBooking\TableCalendar;
use App\TableBooking\TableSlotResolver;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The seller's time slots: the gap, the breaks, the tables in each, and a
 * change on one date or on every week.
 *
 *   php artisan test --filter=TableSlotRulesSmokeTest
 */
final class TableSlotRulesSmokeTest extends TestCase
{
    use RefreshDatabase, SetsUpARestaurant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpRestaurant();
    }

    public function test_the_gap_spaces_the_slots_and_breaks_stay_free(): void
    {
        $evening = ['from_time' => '19:00', 'to_time' => '22:00', 'breaks' => []];
        $this->assertSame(['19:00', '20:00', '21:00'], TableSlotPlan::from($this->slotForm(['gap' => '0', ...$evening]), 3)->times);
        $this->assertSame(['19:00', '20:30'], TableSlotPlan::from($this->slotForm(['gap' => '30', ...$evening]), 3)->times);
        $this->assertSame(['12:00', '13:30', '19:00', '20:30', '22:00'], $this->timesOn('2026-12-22'));
        $this->assertSame([], $this->timesOn('2026-12-27'), 'Sunday was not chosen.');
    }

    public function test_each_wrong_field_has_its_own_message(): void
    {
        foreach (['', '-5', '181', '1.5', 'ten'] as $gap) {
            $this->assertArrayHasKey('gap', TableSlotPlan::errors($this->slotForm(['gap' => $gap]), 3), "Gap '{$gap}'");
        }

        $this->assertStringContainsString('0 to 180', TableSlotPlan::errors($this->slotForm(['gap' => '200']), 3)['gap']);
        $this->assertStringContainsString('between 1 and 3', TableSlotPlan::errors($this->slotForm(['tables' => '4']), 3)['tables']);
        $this->assertArrayHasKey('tables', TableSlotPlan::errors($this->slotForm(['tables' => '0']), 3));
        $this->assertArrayHasKey('tables', TableSlotPlan::errors($this->slotForm(), 0));
        $this->assertArrayHasKey('length', TableSlotPlan::errors($this->slotForm(['length' => '7']), 3));
        $this->assertArrayHasKey('breaks.0.to', TableSlotPlan::errors($this->slotForm(['breaks' => [['from' => '15:00', 'to' => '23:30']]]), 3));
        $this->assertArrayHasKey('to', TableSlotPlan::errors($this->slotForm(['weekly' => false]), 3));
        $this->assertSame([], TableSlotPlan::errors($this->slotForm(['gap' => '0']), 3));
    }

    public function test_one_date_changes_alone_and_every_week_changes_all(): void
    {
        $tuesday = $this->at('2026-12-22');
        $slot = $this->slotAt($tuesday, '19:00');

        app(UpdateTableSlotAction::class)->handle($this->store->id, $slot->id, $tuesday, false, '19:00', '1');
        app(UpdateTableSlotAction::class)->handle($this->store->id, $slot->id, $this->at('2026-12-29'), true, '19:15', '2');
        $this->assertContains('19:15', $this->timesOn('2026-12-29'));
        $this->assertContains('19:00', $this->timesOn('2026-12-22'), 'The date changed on its own keeps its time.');

        $this->book('2026-12-22 19:00');
        $this->refuses('time', fn () => $this->book('2026-12-22 19:00'), 'not free any more');
        $this->assertSame(2, $this->slotAt($this->at('2026-12-29'), '19:15')->tables, 'Next Tuesday keeps 2 tables.');

        app(SetTableSlotActiveAction::class)->handle($this->store->id, $this->slotAt($this->at('2026-12-23'), '12:00')->id, $this->at('2026-12-23'), false, false);
        $this->assertArrayNotHasKey('12:00', app(TableCalendar::class)->on($this->store->id, $this->at('2026-12-23'), 2)->times);
        $this->assertArrayHasKey('12:00', app(TableCalendar::class)->on($this->store->id, $this->at('2026-12-24'), 2)->times);
    }

    public function test_a_booked_slot_keeps_its_time_and_enough_tables(): void
    {
        $tuesday = $this->at('2026-12-22');
        $this->book('2026-12-22 20:30');
        $this->book('2026-12-22 20:30');
        $slot = $this->slotAt($tuesday, '20:30');

        $this->refuses('tables', fn () => app(UpdateTableSlotAction::class)->handle($this->store->id, $slot->id, $tuesday, false, '20:30', '1'), 'Keep at least 2');
        $this->refuses('tables', fn () => app(UpdateTableSlotAction::class)->handle($this->store->id, $slot->id, $tuesday, false, '20:30', '4'), 'between 1 and 3');
        $this->refuses('slot', fn () => app(UpdateTableSlotAction::class)->handle($this->store->id, $slot->id, $tuesday, true, '20:45', '2'));
        $this->refuses('slot', fn () => app(DeleteTableSlotAction::class)->handle($this->store->id, $slot->id, $tuesday, false), 'Switch it off');

        app(DeleteTableSlotAction::class)->handle($this->store->id, $slot->id, $this->at('2026-12-29'), false);
        $this->assertNotContains('20:30', $this->timesOn('2026-12-29'));
        $this->assertContains('20:30', $this->timesOn('2027-01-05'));
    }

    public function test_slots_never_overlap_on_create(): void
    {
        $this->refuses('from_time', fn () => app(CreateTableSlotsAction::class)->handle($this->store->id, $this->slotForm()),
            'This clashes with the 12:00 PM – 01:00 PM slot every Monday.');
        $this->refuses('from_time', fn () => app(CreateTableSlotsAction::class)->handle($this->store->id, $this->slotForm([
            'from' => '2026-12-29', 'to' => '2026-12-29', 'weekly' => false, 'days' => [2], 'breaks' => [], 'from_time' => '19:30', 'to_time' => '20:30',
        ])), 'This clashes with the 07:00 PM – 08:00 PM slot on Tuesday 29/12/2026.');
        $this->assertSame(5, TableBookingSlot::query()->where('weekday', 2)->count(), 'A refused plan makes nothing.');

        $sunday = ['from' => '2026-12-27', 'to' => '2026-12-27', 'weekly' => false, 'days' => [7], 'breaks' => [], 'gap' => '0', 'from_time' => '18:00', 'to_time' => '20:00'];
        $this->assertSame(2, app(CreateTableSlotsAction::class)->handle($this->store->id, $this->slotForm($sunday))->created);
        $this->assertSame(['18:00', '19:00'], $this->timesOn('2026-12-27'));

        $this->refuses('from_time', fn () => app(CreateTableSlotsAction::class)->handle($this->store->id, $this->slotForm(['from' => '2026-12-27', 'days' => [7], 'breaks' => [], 'from_time' => '19:30', 'to_time' => '21:00'])),
            'This clashes with the 07:00 PM – 08:00 PM slot on Sunday 27/12/2026.');
        $touching = app(CreateTableSlotsAction::class)->handle($this->store->id, $this->slotForm(['from' => '2026-12-27', 'days' => [7], 'breaks' => [], 'from_time' => '20:00', 'to_time' => '21:00']));
        $this->assertSame(1, $touching->created, 'A slot may start when another ends.');
    }

    public function test_a_moved_slot_never_overlaps(): void
    {
        $tuesday = $this->at('2026-12-22');
        $slot = $this->slotAt($tuesday, '19:00');

        $this->refuses('time', fn () => app(UpdateTableSlotAction::class)->handle($this->store->id, $slot->id, $tuesday, false, '20:00', '2'),
            'This clashes with the 08:30 PM – 09:30 PM slot on Tuesday 22/12/2026.');
        $this->refuses('time', fn () => app(UpdateTableSlotAction::class)->handle($this->store->id, $slot->id, $tuesday, true, '12:30', '2'),
            'This clashes with the 12:00 PM – 01:00 PM slot every Tuesday.');

        $this->assertSame(1, app(CreateTableSlotsAction::class)->handle($this->store->id, $this->slotForm([
            'from' => '2027-01-05', 'to' => '2027-01-05', 'weekly' => false, 'days' => [2], 'breaks' => [], 'from_time' => '16:00', 'to_time' => '17:00',
        ]))->created);
        $this->refuses('time', fn () => app(UpdateTableSlotAction::class)->handle($this->store->id, $slot->id, $tuesday, true, '15:30', '2'),
            'This clashes with the 04:00 PM – 05:00 PM slot on Tuesday 05/01/2027.');

        app(UpdateTableSlotAction::class)->handle($this->store->id, $slot->id, $tuesday, false, '19:30', '2');
        $this->assertSame(['12:00', '13:30', '19:30', '20:30', '22:00'], $this->timesOn('2026-12-22'), 'Touching the next slot is fine.');
        $this->assertContains('19:00', $this->timesOn('2026-12-29'));
    }

    /** @return list<string> */
    private function timesOn(string $date): array
    {
        return app(TableSlotResolver::class)->openOn($this->store->id, $this->at($date))
            ->map(fn (TableBookingSlot $slot): string => $slot->startLabel())->all();
    }

    private function slotAt(CarbonImmutable $day, string $time): TableBookingSlot
    {
        return app(TableSlotResolver::class)->on($this->store->id, $day)->first(fn (TableBookingSlot $slot): bool => $slot->startLabel() === $time);
    }

    private function refuses(string $field, Closure $try, string $words = ''): void
    {
        try {
            $try();
        } catch (TableBookingRefusedException $e) {
            $this->assertSame($field, $e->field, $e->getMessage());
            $this->assertStringContainsString($words, $e->getMessage());

            return;
        }

        $this->fail('Nothing was refused.');
    }
}
