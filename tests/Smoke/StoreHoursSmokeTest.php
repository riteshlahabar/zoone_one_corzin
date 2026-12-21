<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Seller\AddStoreHolidayAction;
use App\Models\Seller;
use App\Models\SellerHoliday;
use App\Models\SellerWeeklyHour;
use App\Repositories\Contracts\SellerRepositoryContract;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Modules\Seller\Store\Livewire\StoreHolidays;
use Modules\Seller\Store\Livewire\StoreTimingsForm;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\TestCase;

/**
 * Weekly hours and holidays: the open-now rule in PHP and in SQL, the
 * timings form, the holidays card, and the migration of the old window.
 * The clock is pinned (14-12-2026 is a Monday) so nothing depends on when
 * the suite runs.
 *
 *   php artisan test --testsuite=Smoke --filter=StoreHoursSmokeTest
 */
final class StoreHoursSmokeTest extends TestCase
{
    use BuildsACustomerBasket, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('hours');
    }

    public function test_the_single_window_columns_are_gone_and_a_new_store_gets_seven_default_days(): void
    {
        $this->assertFalse(Schema::hasColumn('sellers', 'opens_at'));
        $this->assertFalse(Schema::hasColumn('sellers', 'closes_at'));

        $rival = $this->makeRivalStore('hours');
        $days = $rival->weeklyHours;

        $this->assertCount(7, $days);
        $this->assertSame([1, 2, 3, 4, 5, 6, 7], $days->pluck('weekday')->all());
        $this->assertSame('09:00:00', (string) $days->first()->opens_at);
        $this->assertSame('21:00:00', (string) $days->first()->closes_at);
        $this->assertFalse($days->first()->is_closed);
    }

    public function test_open_now_follows_the_day_of_the_week(): void
    {
        $this->setDay(1, '09:00:00', '18:00:00');
        $this->setDay(2, '09:00:00', '18:00:00', closed: true);

        $this->at('2026-12-14 10:00');
        $this->assertTrue($this->freshStore()->isOpenNow());
        $this->assertSame('09:00 AM – 06:00 PM', $this->freshStore()->tradingHours()->todayLabel());

        $this->at('2026-12-14 18:30');
        $this->assertFalse($this->freshStore()->isOpenNow());

        // Tuesday is marked closed, so its times do not count.
        $this->at('2026-12-15 10:00');
        $this->assertFalse($this->freshStore()->isOpenNow());
        $this->assertSame('Closed today', $this->freshStore()->tradingHours()->todayLabel());
    }

    public function test_an_overnight_window_runs_into_the_next_morning(): void
    {
        $this->setDay(5, '18:00:00', '02:00:00');
        $this->setDay(6, '10:00:00', '12:00:00');

        // 18-12-2026 is a Friday; 01:30 on Saturday is still Friday's window.
        $this->at('2026-12-19 01:30');
        $this->assertTrue($this->freshStore()->isOpenNow());
        $this->assertSame('02:00 AM', $this->freshStore()->tradingHours()->closesAtLabel());

        $this->at('2026-12-19 03:00');
        $this->assertFalse($this->freshStore()->isOpenNow());
    }

    public function test_a_holiday_closes_the_whole_date_and_the_shutter_still_rules(): void
    {
        $this->at('2026-12-14 10:00');
        $this->assertTrue($this->freshStore()->isOpenNow());

        app(AddStoreHolidayAction::class)->handle($this->store, CarbonImmutable::parse('2026-12-14'), 'Festival');
        $this->assertFalse($this->freshStore()->isOpenNow());
        $this->assertSame('Closed today (holiday)', $this->freshStore()->tradingHours()->todayLabel());

        SellerHoliday::query()->delete();
        $this->store->forceFill(['is_open' => false])->save();
        $this->assertFalse($this->freshStore()->isOpenNow());
    }

    /** The directory's "open now" filter is the SQL twin of isOpenNow(). */
    public function test_the_open_now_filter_agrees_with_the_model(): void
    {
        $this->setDay(5, '18:00:00', '02:00:00');
        $this->setDay(6, '10:00:00', '12:00:00');
        $openIds = fn (): array => app(SellerRepositoryContract::class)
            ->publiclyListedQuery(['open_now' => true])->pluck('id')->all();

        foreach (['2026-12-18 19:00' => true, '2026-12-19 01:00' => true, '2026-12-18 12:00' => false] as $when => $open) {
            $this->at($when);
            $this->assertSame($open, $this->freshStore()->isOpenNow(), $when);
            $this->assertSame($open, in_array($this->store->id, $openIds(), true), $when);
        }

        // A holiday on the Friday also kills its spill into Saturday morning.
        app(AddStoreHolidayAction::class)->handle($this->store, CarbonImmutable::parse('2026-12-18'), null);
        $this->at('2026-12-19 01:00');
        $this->assertFalse($this->freshStore()->isOpenNow());
        $this->assertNotContains($this->store->id, $openIds());
    }

    public function test_the_timings_form_saves_a_closed_day(): void
    {
        Livewire::actingAs($this->owner)
            ->test(StoreTimingsForm::class)
            ->set('form.sun_closed', true)
            ->set('form.sat_opens', '10:00')
            ->set('form.sat_closes', '22:30')
            ->call('submit')
            ->assertHasNoErrors();

        $days = $this->freshStore()->weeklyHours->keyBy('weekday');

        $this->assertTrue($days[7]->is_closed);
        $this->assertSame('10:00:00', (string) $days[6]->opens_at);
        $this->assertSame('22:30:00', (string) $days[6]->closes_at);
        $this->assertCount(7, $days);
    }

    public function test_the_holidays_card_adds_refuses_and_removes_only_its_own(): void
    {
        $this->at('2026-12-14 10:00');

        Livewire::actingAs($this->owner)
            ->test(StoreHolidays::class)
            ->set('closedOn', '2026-12-25')
            ->set('note', 'Christmas')
            ->call('add')
            ->assertHasNoErrors()
            ->assertSee('25/12/2026')
            ->set('closedOn', '2026-12-01')
            ->call('add')
            ->assertHasErrors('closedOn')
            ->assertSee('A holiday must be today or later.')
            ->assertDispatched('crud-focus-invalid', field: 'holiday-date');

        $this->assertSame(1, SellerHoliday::query()->where('seller_id', $this->store->id)->count());

        // A rival's holiday id, posted from this store's card, deletes nothing.
        $rival = $this->makeRivalStore('hours');
        $theirs = app(AddStoreHolidayAction::class)->handle($rival, CarbonImmutable::parse('2026-12-31'), null);

        Livewire::actingAs($this->owner)->test(StoreHolidays::class)->call('remove', $theirs->id);
        $this->assertTrue(SellerHoliday::query()->whereKey($theirs->id)->exists());

        $mine = SellerHoliday::query()->where('seller_id', $this->store->id)->firstOrFail();
        Livewire::actingAs($this->owner)->test(StoreHolidays::class)->call('remove', $mine->id);
        $this->assertFalse(SellerHoliday::query()->whereKey($mine->id)->exists());
    }

    public function test_the_store_profile_shows_the_weekly_table(): void
    {
        $this->setDay(7, '10:00:00', '14:00:00', closed: true);
        $this->at('2026-12-14 10:00');

        $this->get(route('customer.store', ['id' => $this->store->id]))
            ->assertOk()
            ->assertSeeText('Monday')
            ->assertSeeText('Sunday')
            ->assertSeeText('Closed')
            ->assertSeeText('Today: 12:00 AM – 11:59 PM IST');
    }

    private function setDay(int $weekday, string $opens, string $closes, bool $closed = false): void
    {
        SellerWeeklyHour::query()
            ->where('seller_id', $this->store->id)
            ->where('weekday', $weekday)
            ->update(['opens_at' => $opens, 'closes_at' => $closes, 'is_closed' => $closed]);
    }

    private function at(string $istDateTime): void
    {
        $this->travelTo(CarbonImmutable::parse($istDateTime, 'Asia/Kolkata'));
    }

    private function freshStore(): Seller
    {
        return $this->store->fresh();
    }
}
