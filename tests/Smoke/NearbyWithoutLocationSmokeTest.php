<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Models\Category;
use App\Models\PincodeCentroid;
use App\Models\Place;
use App\Places\NearbyEntry;
use App\Places\NearbyListing;
use App\Places\NearbyPage;
use App\Places\NearbyReach;
use App\Support\CustomerLocation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Customer\Place\Livewire\NearbyPlaces;
use Tests\TestCase;

/**
 * /places never hides what exists: all of it without a location, the nearest
 * further away when nothing is close.
 *
 *   php artisan test --filter=NearbyWithoutLocationSmokeTest
 */
final class NearbyWithoutLocationSmokeTest extends TestCase
{
    use RefreshDatabase;

    private const PUNE = '411001';

    private const UNPLACED = '560099';

    private Category $clinics;

    private Category $beauty;

    protected function setUp(): void
    {
        parent::setUp();

        PincodeCentroid::query()->create(['pincode' => self::PUNE, 'lat' => 18.5204, 'lng' => 73.8567, 'city' => 'Pune', 'state' => 'Maharashtra']);
        PincodeCentroid::query()->create(['pincode' => self::UNPLACED, 'city' => 'Bengaluru', 'state' => 'Karnataka']);
        $this->clinics = $this->category('Clinics', 1);
        $this->beauty = $this->category('Beauty', 2);
        $this->place('City Clinic', $this->clinics, self::PUNE, 18.53, 73.86);
        $this->place('Hidden Clinic', $this->clinics, self::PUNE, 18.53, 73.86, false);
        $this->place('Delhi Glow', $this->beauty, '110001', 28.61, 77.20);
        $this->place('Mumbai Glow', $this->beauty, '400001', 18.94, 72.83);
    }

    public function test_without_a_location_everything_is_listed_by_name(): void
    {
        $this->assertSame(['City Clinic', 'Delhi Glow', 'Mumbai Glow'], $this->names($this->look(null)));

        Livewire::test(NearbyPlaces::class)
            ->assertSeeInOrder(['City Clinic', 'Delhi Glow', 'Mumbai Glow'])
            ->assertDontSee('Hidden Clinic')->assertDontSee('Where should we look?')->assertDontSee('placeRadius')
            ->set('search', 'mumbai')->assertSee('Mumbai Glow')->assertDontSee('City Clinic')
            ->set('search', 'zzz')->assertSee('No places match your filters');
    }

    public function test_the_list_by_name_is_paged_and_a_page_past_the_end_is_the_last(): void
    {
        $listing = app(NearbyListing::class);

        $this->assertSame(['Mumbai Glow'], $this->names($listing->look(null, 2, 2)));
        $this->assertSame(['Mumbai Glow'], $this->names($listing->look(null, 2, 99)));
        $this->assertSame(3, $listing->look(null, 2, 2)->onMap->count());
    }

    public function test_nothing_close_shows_the_nearest_further_away(): void
    {
        $found = $this->look(self::PUNE, $this->beauty);
        $this->assertSame(NearbyReach::Further, $found->reach);
        $this->assertSame(['Mumbai Glow', 'Delhi Glow'], $this->names($found));

        app(CustomerLocation::class)->set(self::PUNE);
        Livewire::withQueryParams(['type' => 'beauty'])->test(NearbyPlaces::class)
            ->assertSee("selectType('beauty')", false)
            ->assertSee('Nothing within 5 km of pincode 411001. Showing the nearest further away.');

        // What is close still wins.
        $this->assertSame(['City Clinic'], $this->names($this->look(self::PUNE)));
        $this->assertSame(['Delhi Glow'], $this->names($this->look(self::PUNE, null, 'delhi')));
    }

    public function test_a_pincode_that_cannot_be_measured_lists_everything_and_says_so(): void
    {
        $found = $this->look(self::UNPLACED);
        $this->assertSame([NearbyReach::Unmeasured, 3], [$found->reach, $found->rows->total()]);

        app(CustomerLocation::class)->set(self::UNPLACED);
        Livewire::test(NearbyPlaces::class)->assertSee('measure distance from pincode 560099')->assertSee('City Clinic');
    }

    public function test_open_now_looks_further_and_needs_known_hours(): void
    {
        foreach (range(1, 7) as $weekday) {
            Place::query()->where('name', 'Delhi Glow')->sole()->weeklyHours()
                ->create(['weekday' => $weekday, 'opens_at' => '00:00:00', 'closes_at' => '23:59:59', 'is_closed' => false]);
        }

        foreach ([null, self::PUNE] as $pincode) {
            $this->assertSame(['Delhi Glow'], $this->names($this->look($pincode, null, '', true)));
        }
    }

    private function look(?string $pincode, ?Category $category = null, string $search = '', bool $openNow = false): NearbyPage
    {
        return app(NearbyListing::class)->look($pincode, 8, 1, $category?->id, 5, $search, $openNow);
    }

    /** @return list<string> */
    private function names(NearbyPage $page): array
    {
        return $page->rows->getCollection()->map(fn (NearbyEntry $e): string => $e->name)->all();
    }

    private function category(string $name, int $order): Category
    {
        return Category::query()->create(['name' => $name, 'slug' => strtolower($name), 'business_type' => 'service', 'sort_order' => $order, 'is_active' => true]);
    }

    private function place(string $name, Category $category, string $pincode, float $lat, float $lng, bool $active = true): void
    {
        Place::query()->create(['name' => $name, 'category_id' => $category->id, 'address_line' => '12 Station Road', 'area' => 'Camp', 'city' => 'City',
            'district' => 'District', 'state' => 'State', 'pincode' => $pincode, 'lat' => $lat, 'lng' => $lng, 'is_active' => $active]);
    }
}
