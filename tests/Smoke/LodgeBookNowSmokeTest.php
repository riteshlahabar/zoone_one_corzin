<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\BusinessType;
use App\Enums\SellerStatus;
use App\Models\Category;
use App\Models\Seller;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Smoke\Concerns\BuildsEveryStatus;
use Tests\TestCase;

/**
 * Book Now of a lodge: on its store card (home, /search and /stores, where a
 * lodging category leads) and on its own page. It opens the dates, and only
 * shows while the lodge can be booked.
 *
 *   php artisan test --filter=LodgeBookNowSmokeTest
 */
final class LodgeBookNowSmokeTest extends TestCase
{
    use BuildsEveryStatus;
    use RefreshDatabase;

    private Seller $lodge;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('lodge-book');
        $root = Category::query()->create([
            'business_type' => BusinessType::Lodging->value, 'name' => 'Lodges', 'slug' => 'lodges', 'sort_order' => 4, 'is_active' => true,
        ]);
        $this->lodge = $this->storeIn(SellerStatus::Approved, $root, 'Lake Lodge');
        $this->row('lodging_settings', ['seller_id' => $this->lodge->id, 'check_in_time' => '12:00', 'check_out_time' => '11:00', 'cancel_window_hours' => 24]);
        $this->row('lodging_room_types', ['seller_id' => $this->lodge->id, 'name' => 'Lake View Room', 'price_per_night_paise' => 150000, 'max_guests' => 2, 'photos' => '[]', 'is_active' => true]);
        $this->row('lodging_room_types', ['seller_id' => $this->lodge->id, 'name' => 'Old Wing Room', 'price_per_night_paise' => 90000, 'max_guests' => 2, 'photos' => '[]', 'is_active' => false]);
    }

    /** @return array<string, array{0: string}> */
    public static function pagesWithStoreCards(): array
    {
        return ['home' => ['/'], 'search' => ['/search?q=lodge'], 'stores' => ['/stores?in=lodging']];
    }

    #[DataProvider('pagesWithStoreCards')]
    public function test_a_lodges_store_card_opens_its_dates(string $page): void
    {
        $this->get($page)->assertOk()
            ->assertSee('Lake Lodge')
            ->assertSee('aria-label="Book Now Lake Lodge"', false)
            ->assertSee(route('customer.lodging.book', ['id' => $this->lodge->id]), false)
            ->assertDontSee('aria-label="Book Now '.$this->store->store_name.'"', false);

        $this->get(route('customer.lodging.book', ['id' => $this->lodge->id]))->assertOk()->assertSee('When will you stay?');
    }

    #[DataProvider('pagesWithStoreCards')]
    public function test_a_lodge_that_cannot_be_booked_yet_has_no_book_now(string $page): void
    {
        DB::table('lodging_settings')->delete();
        $this->get($page)->assertOk()->assertSee('Lake Lodge')->assertDontSee('Book Now</a>', false);

        $this->row('lodging_settings', ['seller_id' => $this->lodge->id, 'check_in_time' => '12:00', 'check_out_time' => '11:00', 'cancel_window_hours' => 24]);
        DB::table('lodging_room_types')->update(['is_active' => false]);
        $this->get($page)->assertOk()->assertSee('Lake Lodge')->assertDontSee('Book Now</a>', false);
    }

    #[DataProvider('pagesWithStoreCards')]
    public function test_the_lodges_on_a_page_cost_one_query_and_none_without_a_lodge(string $page): void
    {
        $this->storeIn(SellerStatus::Approved, $this->lodge->category, 'Second Lodge');
        $this->assertSame(1, $this->lodgingQueries($page));

        DB::table('sellers')->where('category_id', $this->lodge->category_id)->update(['is_published' => false]);
        $this->assertSame(0, $this->lodgingQueries($page));
    }

    public function test_the_lodges_own_page_has_book_now_at_the_top_and_on_every_room(): void
    {
        $page = route('customer.store', ['id' => $this->lodge->id]);

        $this->get($page)->assertOk()
            ->assertSee('Choose dates')->assertDontSee('Book a Room')
            ->assertSeeInOrder(['Book Now</a>', 'aria-label="Book Now Lake View Room"'], false)
            ->assertDontSee('Old Wing Room');

        DB::table('lodging_settings')->delete();
        $this->get($page)->assertOk()->assertSee('Lake View Room')->assertSee('Not taking bookings right now')->assertDontSee('Book Now</a>', false);
    }

    private function lodgingQueries(string $page): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get($page)->assertOk();
        DB::disableQueryLog();

        return collect(DB::getQueryLog())->filter(fn (array $q): bool => str_contains($q['query'], 'lodging_'))->count();
    }
}
