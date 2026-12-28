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
 * /places lists everything by name without a location, only what is near with
 * one, and only the pincode's own when its distances cannot be measured.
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
        PincodeCentroid::query()->create(['pincode' => '110001', 'lat' => 28.61, 'lng' => 77.20, 'city' => 'Delhi', 'state' => 'Delhi']);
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

    public function test_with_a_location_what_is_further_away_is_never_listed(): void
    {
        $found = $this->look(self::PUNE, $this->beauty);
        $this->assertSame([NearbyReach::Near, []], [$found->reach, $this->names($found)]);

        app(CustomerLocation::class)->set(self::PUNE);
        Livewire::withQueryParams(['type' => 'beauty'])->test(NearbyPlaces::class)
            ->assertSee("selectType('beauty')", false)
            ->assertSeeText('No beauty within 5 km of pincode 411001. Try a bigger distance.')
            ->assertDontSee('Mumbai Glow');

        $this->assertSame(['City Clinic'], $this->names($this->look(self::PUNE)));
        $this->assertSame([], $this->names($this->look(self::PUNE, null, 'delhi')));
    }

    public function test_a_pincode_that_cannot_be_measured_lists_only_its_own_by_name(): void
    {
        $this->place('Whitefield Glow', $this->beauty, self::UNPLACED, 12.97, 77.75);
        $this->place('Whitefield Clinic', $this->clinics, self::UNPLACED, 12.98, 77.75);

        $found = $this->look(self::UNPLACED);
        $this->assertSame([NearbyReach::Unmeasured, ['Whitefield Clinic', 'Whitefield Glow'], 2], [$found->reach, $this->names($found), $found->onMap->count()]);
        $this->assertSame(['Whitefield Glow'], $this->names($this->look(self::UNPLACED, $this->beauty)));

        app(CustomerLocation::class)->set(self::UNPLACED);
        Livewire::test(NearbyPlaces::class)
            ->assertSee('so only places in it are listed.')->assertSee('In pincode 560099')->assertSee('2 places found.')
            ->assertDontSee('City Clinic')->assertDontSee('placeRadius')->assertDontSee(' away')
            ->set('search', 'mumbai')->assertSeeText('No places in pincode 560099 match your search.');
    }

    public function test_a_pincode_that_cannot_be_measured_and_has_nothing_says_what_to_do(): void
    {
        $nothing = 'in pincode 560099. We can\'t measure distance from this pincode yet. Press "Use my current location" to see what is near you.';

        app(CustomerLocation::class)->set(self::UNPLACED);
        foreach (['all' => 'Nothing', 'beauty' => 'No beauty', 'stores' => 'No stores'] as $tab => $none) {
            Livewire::withQueryParams(['type' => $tab])->test(NearbyPlaces::class)->assertSeeText("{$none} {$nothing}")
                ->assertDontSee('City Clinic')->assertDontSee('Mumbai Glow')->assertDontSee('bigger distance')->assertSee('data-pins="[]"', false);
        }

        $this->get(route('customer.home'))->assertOk()->assertSeeText("Nothing {$nothing}")->assertDontSee('City Clinic');
    }

    public function test_open_now_needs_known_hours_and_stays_in_the_distance(): void
    {
        foreach (range(1, 7) as $weekday) {
            Place::query()->where('name', 'Delhi Glow')->sole()->weeklyHours()
                ->create(['weekday' => $weekday, 'opens_at' => '00:00:00', 'closes_at' => '23:59:59', 'is_closed' => false]);
        }

        $this->assertSame(['Delhi Glow'], $this->names($this->look(null, null, '', true)));
        $this->assertSame([], $this->names($this->look(self::PUNE, null, '', true)));
        $this->assertSame(['Delhi Glow'], $this->names($this->look('110001', null, '', true)));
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
