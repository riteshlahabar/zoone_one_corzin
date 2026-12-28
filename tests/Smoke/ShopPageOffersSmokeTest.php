<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Repositories\Contracts\OfferRepositoryContract;
use App\Support\CustomerLocation;
use App\Support\IstDate;
use Database\Seeders\PincodeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Modules\Customer\Shell\PendingCoupon;
use Modules\Customer\Store\Livewire\StoreOffers;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\Smoke\Concerns\MakesCoupons;
use Tests\TestCase;

/**
 * Offers on `/stores/{id}` and the best-offer badge on store cards: live
 * coupons only, each card opens its own offer, Apply remembers the code for this store, another store's or
 * an ended offer is refused, and "best" is the Offers page's Highest discount.
 *
 *   php artisan test --testsuite=Smoke --filter=ShopPageOffersSmokeTest
 */
final class ShopPageOffersSmokeTest extends TestCase
{
    use BuildsACustomerBasket;
    use MakesCoupons;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('shop-offers');
    }

    public function test_a_store_without_a_live_offer_has_no_section(): void
    {
        $this->makeCoupon(['code' => 'OFF10', 'is_active' => false]);

        $this->get(route('customer.store', $this->store->id))->assertOk()
            ->assertDontSeeText('Offers at this shop');
        $this->get(route('customer.stores'))->assertOk()
            ->assertDontSee('class="offer-badge"', false);
    }

    public function test_the_page_shows_live_offers_only(): void
    {
        $this->makeCoupon(['code' => 'LIVE50', 'title' => 'Half price', 'percent_off' => 50, 'min_order_rupees' => '499']);
        $this->makeCoupon(['code' => 'OLD10', 'title' => 'Expired deal',
            'starts_at' => IstDate::now()->subDays(5)->format('Y-m-d\TH:i'),
            'ends_at' => IstDate::now()->subDay()->format('Y-m-d\TH:i')]);

        $this->get(route('customer.store', $this->store->id))->assertOk()
            ->assertSeeText('Offers at this shop')
            ->assertSeeText('50% OFF')
            ->assertSeeText('LIVE50')
            ->assertSeeText('50% off up to ₹100 on orders of ₹499 or more.')
            ->assertSeeText('Valid until '.IstDate::date(IstDate::now()->addDays(7)))
            ->assertSeeText('Applies to products and services')
            ->assertDontSeeText('Expired deal');
    }

    public function test_every_card_opens_its_own_offer_whatever_the_pincode(): void
    {
        $this->seed(PincodeSeeder::class);

        foreach (['products', 'services', 'both'] as $use) {
            $this->makeCoupon(['code' => 'FOR'.strtoupper($use), 'title' => "Deal for {$use}", 'applies_to' => $use]);
        }

        // Everywhere, the store's own pincode, and one it does not sell to: the page shows its offers in all three.
        foreach (['', '411001', '110001'] as $pincode) {
            $this->withSession([CustomerLocation::SESSION_KEY => $pincode]);
            $html = (string) $this->get(route('customer.store', $this->store->id))->assertOk()
                ->assertSee('#storeProfile .offerlink:after{content:"";position:absolute;inset:0', false)
                ->getContent();

            $this->assertSame(3, preg_match_all('~<article class="shopoffer.*?</article>~s', $html, $cards));

            foreach ($cards[0] as $card) {
                $this->assertSame(1, preg_match('~<h4><a class="offerlink" href="([^"]+)" wire:navigate>([^<]+)</a></h4>~', $card, $link), $card);
                $this->assertSame(1, substr_count($card, '<a '));
                $this->assertStringNotContainsString('View offer', $card);
                $this->get($link[1])->assertOk()->assertSeeText($link[2]);
            }
        }
    }

    public function test_a_chosen_card_still_opens_its_offer(): void
    {
        $offer = $this->makeCoupon(['code' => 'SAVE50', 'title' => 'Half price']);

        Livewire::test(StoreOffers::class, ['storeId' => $this->store->id])
            ->call('apply', $offer->id)
            ->assertSeeText('Chosen')
            ->assertSeeHtml('<a class="offerlink" href="'.route('customer.offer', $offer->id).'" wire:navigate>Half price</a>');
    }

    public function test_a_guest_applies_an_offer(): void
    {
        $offer = $this->makeCoupon(['code' => 'SAVE50', 'applies_to' => 'products']);

        Livewire::test(StoreOffers::class, ['storeId' => $this->store->id])
            ->call('apply', $offer->id)
            ->assertHasNoErrors()
            ->assertSeeText('SAVE50 will be applied in your cart or at checkout.')
            ->assertSeeText('Chosen');

        $this->assertSame('SAVE50', app(PendingCoupon::class)->peek((int) $this->store->id));
    }

    public function test_a_services_offer_speaks_of_booking(): void
    {
        $offer = $this->makeCoupon(['code' => 'CLEAN20', 'applies_to' => 'services']);

        Livewire::test(StoreOffers::class, ['storeId' => $this->store->id])
            ->call('apply', $offer->id)
            ->assertSeeText('CLEAN20 will be applied when you book.');
    }

    public function test_another_stores_or_an_ended_offer_is_refused(): void
    {
        $this->makeCoupon(['code' => 'LIVE10']);
        $foreign = $this->makeCoupon(['code' => 'RIVAL10'], (int) $this->makeRivalStore('shop-offers')->id);
        $ended = $this->makeCoupon(['code' => 'OFF10', 'is_active' => false]);

        foreach ([$foreign->id, $ended->id, 999999] as $id) {
            Livewire::test(StoreOffers::class, ['storeId' => $this->store->id])
                ->call('apply', $id)
                ->assertHasErrors('offer')
                ->assertSeeText('no longer available');
        }

        $this->assertNull(app(PendingCoupon::class)->peek((int) $this->store->id));
    }

    public function test_a_cart_that_already_has_a_coupon_is_explained(): void
    {
        $old = $this->makeCoupon(['code' => 'OLDONE', 'applies_to' => 'products']);
        $new = $this->makeCoupon(['code' => 'NEWONE', 'applies_to' => 'products']);
        $this->addToBasket($this->makePublishedItem())->forceFill(['coupon_id' => $old->id])->save();

        Livewire::actingAs($this->customer)
            ->test(StoreOffers::class, ['storeId' => $this->store->id])
            ->assertSeeText('In your cart')
            ->call('apply', $new->id)
            ->assertSeeText('Your cart here already uses OLDONE')
            ->assertDontSeeText('NEWONE will be applied');
    }

    public function test_many_offers_are_folded_and_the_chosen_one_always_shows(): void
    {
        foreach ([50, 40, 30, 20, 10] as $percent) {
            $this->makeCoupon(['code' => "DEAL{$percent}", 'percent_off' => $percent]);
        }

        app(PendingCoupon::class)->remember((int) $this->store->id, 'DEAL10');

        Livewire::test(StoreOffers::class, ['storeId' => $this->store->id])
            ->assertSeeInOrder(['DEAL50', 'DEAL40', 'DEAL10'])
            ->assertDontSeeText('DEAL30')
            ->call('toggleAll')
            ->assertSeeText('DEAL30');
    }

    public function test_the_card_badge_is_the_highest_discount_in_one_query(): void
    {
        // ₹100 off ₹400 = 25%, above 20%; a flat coupon with no minimum ranks last.
        $this->makeCoupon(['code' => 'TWENTY', 'percent_off' => 20]);
        $this->makeCoupon(['code' => 'FLAT100', 'type' => 'flat', 'percent_off' => null, 'max_discount_rupees' => null,
            'flat_off_rupees' => '100', 'min_order_rupees' => '400']);
        $this->makeCoupon(['code' => 'FLAT500', 'type' => 'flat', 'percent_off' => null, 'max_discount_rupees' => null,
            'flat_off_rupees' => '500']);
        $rival = $this->makeRivalStore('shop-offers');
        $this->makeCoupon(['code' => 'RIVAL10'], (int) $rival->id);

        DB::enableQueryLog();
        $best = app(OfferRepositoryContract::class)
            ->bestForStores([(int) $this->store->id, (int) $rival->id], IstDate::now());
        $this->assertCount(1, DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertSame('FLAT100', $best[$this->store->id]->code);
        $this->assertSame('RIVAL10', $best[$rival->id]->code);

        foreach ([route('customer.stores'), route('customer.search', ['q' => $this->store->store_name])] as $url) {
            $this->get($url)->assertOk()->assertSee('<span class="offer-badge">₹100 OFF</span>', false);
        }
    }
}
