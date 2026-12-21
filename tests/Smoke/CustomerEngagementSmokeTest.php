<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Engagement\FavouriteStoreAction;
use App\Actions\Engagement\RecordItemViewAction;
use App\Actions\Engagement\SaveToWishlistAction;
use App\Enums\UserRole;
use App\Models\FavouriteStore;
use App\Models\RecentlyViewedItem;
use App\Models\User;
use App\Models\WishlistItem;
use App\Support\IstDate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Customer\Engagement\Livewire\FavouriteStoreButton;
use Modules\Customer\Engagement\Livewire\FavouriteStores;
use Modules\Customer\Engagement\Livewire\RecentlyViewed;
use Modules\Customer\Engagement\Livewire\Wishlist;
use Modules\Customer\Engagement\Livewire\WishlistButton;
use Tests\Smoke\Concerns\DrivesCustomerOrders;
use Tests\TestCase;

/**
 * Wishlist, Favourite Stores and Recently Viewed (lane B): the gate, the
 * buttons that fill them, the lists, and the IDOR proofs — every list is read
 * with Auth::id(), and an id from the browser only ever acts inside the
 * account and only on a publicly listed row.
 *
 *   php artisan test --filter=CustomerEngagementSmokeTest
 */
final class CustomerEngagementSmokeTest extends TestCase
{
    use DrivesCustomerOrders;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildOrderFixture('engagement');
    }

    public function test_a_guest_is_sent_to_sign_in_from_every_engagement_screen(): void
    {
        foreach (['wishlist', 'favourite-stores', 'recently-viewed', 'reviews', 'security', 'help'] as $screen) {
            $this->get(route('customer.account.'.$screen))->assertRedirect(route('customer.login'));
        }
    }

    public function test_every_screen_renders_for_a_signed_in_customer_with_the_rail_links(): void
    {
        foreach (['wishlist', 'favourite-stores', 'recently-viewed', 'reviews', 'security', 'help'] as $screen) {
            $this->actingAs($this->customer)
                ->get(route('customer.account.'.$screen))
                ->assertOk()
                ->assertSee('<aside class="sidebar">', false)
                ->assertSee(route('customer.account.wishlist'), false)
                ->assertSee(route('customer.account.help'), false);
        }
    }

    /** The header heart shows to customers and guests; a seller's click on it would end their panel session. */
    public function test_the_header_wishlist_icon_is_for_customers_and_guests_only(): void
    {
        $icon = '<a class="iconbtn" href="'.route('customer.account.wishlist').'" aria-label="Wishlist">';

        $this->get(route('customer.home'))->assertOk()->assertSee($icon, false);
        $this->actingAs($this->customer)->get(route('customer.home'))->assertOk()->assertSee($icon, false);

        foreach ([UserRole::Seller, UserRole::Admin] as $role) {
            $user = User::query()->create([
                'name' => 'Header '.$role->value,
                'email' => 'header-'.$role->value.'@zooneone.test',
                'password' => 'password',
                'role' => $role,
                'is_active' => true,
            ]);

            $this->actingAs($user)->get(route('customer.home'))->assertOk()
                ->assertDontSee(route('customer.account.wishlist'), false);
        }
    }

    public function test_the_wishlist_and_favourite_stores_pages_link_to_each_other(): void
    {
        foreach (['wishlist' => 'favourite-stores', 'favourite-stores' => 'wishlist'] as $page => $other) {
            $this->actingAs($this->customer)
                ->get(route('customer.account.'.$page))
                ->assertOk()
                ->assertSee('<a class="btn light" href="'.route('customer.account.'.$other).'">', false);
        }
    }

    public function test_the_item_page_heart_saves_and_removes_and_lists_on_the_wishlist(): void
    {
        $item = $this->makePublishedItem('Saved pack');

        Livewire::actingAs($this->customer)
            ->test(WishlistButton::class, ['itemId' => $item->id])
            ->assertSee('Save to wishlist')
            ->call('toggle')
            ->assertSee('Saved to wishlist');

        $this->assertTrue(WishlistItem::query()->where('customer_id', $this->customer->id)->exists());

        Livewire::actingAs($this->customer)
            ->test(Wishlist::class)
            ->assertSee('Saved pack')
            ->assertSee('1 SAVED ITEM')
            ->call('remove', $item->id)
            ->assertDontSee('Saved pack');

        $this->assertSame(0, WishlistItem::query()->count());
    }

    public function test_saving_twice_writes_one_row(): void
    {
        $item = $this->makePublishedItem();

        $button = Livewire::actingAs($this->customer)->test(WishlistButton::class, ['itemId' => $item->id]);
        $button->call('toggle');

        app(SaveToWishlistAction::class)->handle($this->customer, $item);

        $this->assertSame(1, WishlistItem::query()->count());
    }

    public function test_an_unlisted_item_cannot_be_saved_from_a_smuggled_id(): void
    {
        // The rival store is still pending, so its item is not publicly listed.
        $hidden = $this->makeRivalItem($this->makeRivalStore('engagement-hidden'));

        Livewire::actingAs($this->customer)
            ->test(WishlistButton::class, ['itemId' => $hidden->id])
            ->call('toggle')
            ->assertStatus(404);

        $this->assertSame(0, WishlistItem::query()->count());
    }

    public function test_a_guest_pressing_the_heart_is_sent_to_sign_in(): void
    {
        $item = $this->makePublishedItem();

        Livewire::test(WishlistButton::class, ['itemId' => $item->id])
            ->call('toggle')
            ->assertRedirect(route('customer.login'));

        $this->assertSame(0, WishlistItem::query()->count());
    }

    public function test_one_customer_never_sees_or_removes_another_customers_saves(): void
    {
        $item = $this->makePublishedItem('Private pack');
        $stranger = $this->makeStranger();

        Livewire::actingAs($stranger)->test(WishlistButton::class, ['itemId' => $item->id])->call('toggle');

        Livewire::actingAs($this->customer)
            ->test(Wishlist::class)
            ->assertDontSee('Private pack')
            ->call('remove', $item->id);

        $this->assertSame(1, WishlistItem::query()->where('customer_id', $stranger->id)->count());
    }

    public function test_the_wishlist_searches_sorts_and_exports(): void
    {
        $cheap = $this->makePublishedItem('Cheap pack', '50');
        $dear = $this->makePublishedItem('Dear pack', '900');

        foreach ([$cheap, $dear] as $item) {
            app(SaveToWishlistAction::class)->handle($this->customer, $item);
        }

        Livewire::actingAs($this->customer)
            ->test(Wishlist::class)
            ->set('search', 'Dear')
            ->assertSee('Dear pack')
            ->assertDontSee('Cheap pack')
            ->set('search', '')
            ->set('sort', 'item_price_paise:asc')
            ->assertSeeInOrder(['Cheap pack', 'Dear pack'])
            ->set('sort', 'item_price_paise:desc')
            ->assertSeeInOrder(['Dear pack', 'Cheap pack'])
            ->set('sort', 'nonsense:asc')
            ->assertSet('sort', '');

        foreach (['csv'] as $format) {
            Livewire::actingAs($this->customer)
                ->test(Wishlist::class)
                ->call('export', $format)
                ->assertFileDownloaded();
        }
    }

    public function test_the_store_heart_favourites_and_the_list_shows_it(): void
    {
        Livewire::actingAs($this->customer)
            ->test(FavouriteStoreButton::class, ['sellerId' => $this->store->id])
            ->call('toggle')
            ->assertSee('Favourite store');

        Livewire::actingAs($this->customer)
            ->test(FavouriteStores::class)
            ->assertSee($this->store->store_name)
            ->assertSee('1 FAVOURITE')
            ->call('remove', $this->store->id);

        $this->assertSame(0, FavouriteStore::query()->count());
    }

    public function test_a_store_that_is_not_publicly_listed_cannot_be_favourited(): void
    {
        $pending = $this->makeRivalStore('engagement-fav');

        Livewire::actingAs($this->customer)
            ->test(FavouriteStoreButton::class, ['sellerId' => $pending->id])
            ->call('toggle')
            ->assertStatus(404);

        $this->assertSame(0, FavouriteStore::query()->count());
    }

    public function test_opening_an_item_page_records_a_view_for_a_customer_only(): void
    {
        $item = $this->makePublishedItem('Viewed pack');

        $this->get(route('customer.item', $item->id))->assertOk();
        $this->assertSame(0, RecentlyViewedItem::query()->count());

        $this->actingAs($this->customer)->get(route('customer.item', $item->id))->assertOk();
        $this->actingAs($this->customer)->get(route('customer.item', $item->id))->assertOk();

        $this->assertSame(1, RecentlyViewedItem::query()->where('customer_id', $this->customer->id)->count());

        Livewire::actingAs($this->customer)
            ->test(RecentlyViewed::class)
            ->assertSee('Viewed pack')
            ->call('toggleSave', $item->id)
            ->call('clearHistory')
            ->assertDontSee('Viewed pack');

        $this->assertSame(1, WishlistItem::query()->count());
        $this->assertSame(0, RecentlyViewedItem::query()->count());
    }

    /** Every time column is written on one clock, so "viewed" is not hours out. */
    public function test_engagement_times_are_stored_on_the_same_clock_as_every_other_row(): void
    {
        $this->travelTo(IstDate::today()->setTime(10, 0));
        $item = $this->makePublishedItem('Viewed pack');
        app(RecordItemViewAction::class)->handle($this->customer, $item);
        app(SaveToWishlistAction::class)->handle($this->customer, $item);
        app(FavouriteStoreAction::class)->handle($this->customer, $this->store);

        foreach ([
            RecentlyViewedItem::query()->sole()->viewed_at,
            WishlistItem::query()->sole()->created_at,
            FavouriteStore::query()->sole()->created_at,
        ] as $stored) {
            $this->assertSame(now()->toDateTimeString(), $stored->toDateTimeString());
        }

        $this->travel(1)->minutes();
        Livewire::actingAs($this->customer)->test(RecentlyViewed::class)->assertSee('VIEWED 1 MINUTE AGO');
    }

    public function test_recently_viewed_is_trimmed_to_the_newest_rows(): void
    {
        $items = [];

        for ($i = 0; $i < RecentlyViewedItem::KEEP + 2; $i++) {
            $items[] = $this->makePublishedItem('Pack '.$i, (string) (100 + $i));
        }

        foreach ($items as $item) {
            app(RecordItemViewAction::class)->handle($this->customer, $item);
            $this->travel(1)->seconds();
        }

        $this->assertSame(RecentlyViewedItem::KEEP, RecentlyViewedItem::query()->count());
        $this->assertFalse(RecentlyViewedItem::query()->where('item_id', $items[0]->id)->exists());
    }

    private function makeStranger(): User
    {
        return User::query()->create([
            'name' => 'Someone Else',
            'email' => 'engagement-stranger-'.uniqid().'@zooneone.test',
            'password' => 'password',
            'role' => UserRole::Customer,
            'is_active' => true,
        ]);
    }
}
