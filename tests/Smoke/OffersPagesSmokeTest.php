<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Coupon\DeactivateCouponAction;
use App\Actions\Seller\ApproveSellerAction;
use App\Enums\BusinessType;
use App\Models\Seller;
use App\Support\CustomerLocation;
use App\Support\IstDate;
use Database\Seeders\PincodeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Customer\Offer\Livewire\OfferList;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\Smoke\Concerns\MakesCoupons;
use Tests\TestCase;

/**
 * `/offers` and `/offers/{id}`: the header link, only live coupons of trading
 * stores covering the customer's pincode, cards that open their own offer,
 * filters and sort, the details 404 rules, the Shop now link carrying the code, and escaped coupon text.
 *
 *   php artisan test --testsuite=Smoke --filter=OffersPagesSmokeTest
 */
final class OffersPagesSmokeTest extends TestCase
{
    use BuildsACustomerBasket;
    use MakesCoupons;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('offers');
        $this->seed(PincodeSeeder::class);
    }

    public function test_the_header_links_to_offers(): void
    {
        $this->get(route('customer.home'))->assertOk()
            ->assertSee('href="'.route('customer.offers').'"', false)
            ->assertSeeText('Offers');
    }

    public function test_the_list_shows_only_live_coupons_of_covering_trading_stores(): void
    {
        $this->makeCoupon(['code' => 'LIVE10', 'title' => 'Live deal']);
        $this->makeCoupon(['code' => 'OLD10', 'title' => 'Expired deal',
            'starts_at' => IstDate::now()->subDays(5)->format('Y-m-d\TH:i'),
            'ends_at' => IstDate::now()->subDay()->format('Y-m-d\TH:i')]);
        $this->makeCoupon(['code' => 'OFF10', 'title' => 'Switched off deal', 'is_active' => false]);
        $blocked = $this->makeCoupon(['code' => 'BLOCK10', 'title' => 'Blocked deal']);
        app(DeactivateCouponAction::class)->handle($blocked, $this->marketplaceAdmin);

        $rival = $this->tradingRival();
        $this->makeCoupon(['code' => 'RIVAL10', 'title' => 'Rival deal'], (int) $rival->id);

        $this->withSession([CustomerLocation::SESSION_KEY => '411001'])
            ->get(route('customer.offers'))->assertOk()
            ->assertSeeText('Live deal')
            ->assertSeeText('Smoke Kitchen')
            ->assertSeeText('Valid until '.IstDate::date(IstDate::now()->addDays(7)))
            ->assertSeeText('Applies to products and services')
            ->assertDontSeeText('Expired deal')
            ->assertDontSeeText('Switched off deal')
            ->assertDontSeeText('Blocked deal')
            ->assertDontSeeText('Rival deal');

        // The rival's own pincode sees the rival, not the Pune store.
        $this->withSession([CustomerLocation::SESSION_KEY => '411002'])
            ->get(route('customer.offers'))->assertOk()
            ->assertSeeText('Rival deal')
            ->assertDontSeeText('Live deal');
    }

    public function test_the_whole_card_opens_its_own_offer(): void
    {
        $urls = [];

        foreach (['First "best" deal', 'Second deal'] as $i => $title) {
            $urls[$title] = route('customer.offer', $this->makeCoupon(['code' => "CARD{$i}", 'title' => $title])->id);
        }

        $html = (string) $this->withSession([CustomerLocation::SESSION_KEY => '411001'])
            ->get(route('customer.offers'))->assertOk()
            ->assertSee('#offersDeals .deal-link:after{content:"";position:absolute;inset:0', false)
            ->getContent();

        $this->assertSame(2, preg_match_all('~<article class="deal">.*?</article>~s', $html, $cards));

        foreach ($cards[0] as $card) {
            $title = str_contains($card, 'Second deal') ? 'Second deal' : 'First "best" deal';
            $link = 'href="'.$urls[$title].'" wire:navigate';

            // The title's link covers the card; View offer is a second way in, but not a second tab stop.
            $this->assertStringContainsString('<h3><a class="deal-link" '.$link.'>'.e($title).'</a></h3>', $card);
            $this->assertMatchesRegularExpression('~<a class="claim" '.preg_quote($link, '~')
                .'\s+tabindex="-1" aria-label="View offer: '.preg_quote(e($title), '~').'">~', $card);
            $this->assertSame(2, substr_count($card, '<a '));
            $this->assertStringNotContainsString('onclick', $card);
            $this->get($urls[$title])->assertOk()->assertSeeText($title);
        }
    }

    public function test_a_store_that_stops_trading_loses_its_offers(): void
    {
        $this->makeCoupon(['code' => 'LIVE10', 'title' => 'Live deal']);
        $this->store->forceFill(['status' => 'suspended'])->save();

        $this->get(route('customer.offers'))->assertOk()
            ->assertDontSeeText('Live deal')
            ->assertSeeText('No matching offers found');
    }

    public function test_filters_and_sort(): void
    {
        $this->makeCoupon(['code' => 'HALF60', 'title' => 'Sixty off', 'percent_off' => 60, 'min_order_rupees' => '999',
            'ends_at' => IstDate::now()->addDays(20)->format('Y-m-d\TH:i')]);
        $this->makeCoupon(['code' => 'FLAT50', 'title' => 'Flat fifty', 'type' => 'flat', 'percent_off' => null,
            'max_discount_rupees' => null, 'flat_off_rupees' => '50', 'min_order_rupees' => '400',
            'ends_at' => IstDate::now()->addDays(2)->format('Y-m-d\TH:i')]);
        $this->makeCoupon(['code' => 'TEN10', 'title' => 'Ten percent', 'min_order_rupees' => '200',
            'ends_at' => IstDate::now()->addDays(10)->format('Y-m-d\TH:i')]);

        $titles = fn ($component): array => $component->viewData('offers')->pluck('title')->all();

        $page = Livewire::test(OfferList::class);
        $this->assertSame(['Ten percent', 'Flat fifty', 'Sixty off'], $titles($page));

        $this->assertSame(['Ten percent', 'Flat fifty'], $titles($page->call('selectDeal', 'under499')));
        $this->assertSame(['Sixty off'], $titles($page->call('selectDeal', 'half')));
        $this->assertSame(['Flat fifty'], $titles($page->call('selectDeal', 'ending')));

        $page->call('selectDeal', '');
        // 60% > ₹50 off ₹400 (12.5%) > 10%.
        $this->assertSame(['Sixty off', 'Flat fifty', 'Ten percent'], $titles($page->set('sort', 'discount')));
        $this->assertSame(['Flat fifty', 'Ten percent', 'Sixty off'], $titles($page->set('sort', 'ending')));

        $page->set('sort', 'cheapest')->assertHasErrors(['sort' => 'in'])->assertSee('Choose one of the listed sort orders.');

        $other = $this->rivalVertical();
        $this->assertSame([], $titles($page->set('sort', 'featured')->call('selectCategory', $other)));
        $this->assertCount(3, $titles($page->call('selectCategory', $this->vertical->value)));
    }

    public function test_details_page_and_shop_now_link_carry_the_code(): void
    {
        $coupon = $this->makeCoupon(['code' => 'GOODS20', 'title' => 'Goods deal', 'percent_off' => 20,
            'applies_to' => 'products', 'min_order_rupees' => '300']);

        $this->get(route('customer.offer', $coupon->id))->assertOk()
            ->assertSeeText('Goods deal')
            ->assertSeeText('GOODS20')
            ->assertSeeText('20% OFF')
            ->assertSeeText('You save 20% of your order, up to ₹100')
            ->assertSee('href="'.route('customer.store', ['id' => $this->store->id, 'coupon' => 'GOODS20']).'"', false)
            ->assertDontSee('Book now')
            ->assertDontSee('Mobile number');
    }

    public function test_details_404_rules(): void
    {
        $expired = $this->makeCoupon(['code' => 'OLD10',
            'starts_at' => IstDate::now()->subDays(5)->format('Y-m-d\TH:i'),
            'ends_at' => IstDate::now()->subDay()->format('Y-m-d\TH:i')]);
        $blocked = $this->makeCoupon(['code' => 'BLOCK10']);
        app(DeactivateCouponAction::class)->handle($blocked, $this->marketplaceAdmin);
        $live = $this->makeCoupon(['code' => 'LIVE10']);

        $this->get(route('customer.offer', $expired->id))->assertNotFound();
        $this->get(route('customer.offer', $blocked->id))->assertNotFound();
        $this->get(route('customer.offer', 999999))->assertNotFound();
        $this->get(route('customer.offer', $live->id))->assertOk();

        // Out of the store's coverage it is not listed, but it opens: the store's own page links to it.
        $this->withSession([CustomerLocation::SESSION_KEY => '110001']);
        $this->get(route('customer.offers'))->assertOk()->assertSeeText('No matching offers found');
        $this->get(route('customer.offer', $live->id))->assertOk();

        $this->store->forceFill(['status' => 'suspended'])->save();
        $this->get(route('customer.offer', $live->id))->assertNotFound();
    }

    public function test_coupon_text_is_escaped(): void
    {
        $coupon = $this->makeCoupon(['code' => 'XSS10', 'title' => '<script>alert(1)</script>']);

        $this->get(route('customer.offers'))->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);

        $this->get(route('customer.offer', $coupon->id))->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    private function tradingRival(): Seller
    {
        $rival = $this->makeRivalStore('offers');
        $this->giveVerifiedKyc($rival);
        app(ApproveSellerAction::class)->handle($rival, $this->marketplaceAdmin);
        $rival->refresh()->forceFill(['is_published' => true])->save();

        return $rival->refresh();
    }

    /** Another business type with no stores in it. */
    private function rivalVertical(): string
    {
        return $this->vertical === BusinessType::Service ? BusinessType::Product->value : BusinessType::Service->value;
    }
}
