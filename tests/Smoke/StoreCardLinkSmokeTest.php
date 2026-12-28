<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Engagement\FavouriteStoreAction;
use App\Enums\BusinessType;
use App\Enums\SellerStatus;
use App\Models\Category;
use App\Models\Seller;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Smoke\Concerns\BuildsEveryStatus;
use Tests\Smoke\Concerns\PlacesThingsAtDistances;
use Tests\TestCase;

/**
 * A store or place card opens its page wherever it is clicked: the name is a
 * real link that covers the card (shell.card-link-css), and every other link
 * and button stays outside it with its own job.
 *
 *   php artisan test --filter=StoreCardLinkSmokeTest
 */
final class StoreCardLinkSmokeTest extends TestCase
{
    use BuildsEveryStatus;
    use PlacesThingsAtDistances;
    use RefreshDatabase;

    private Seller $lodge;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('card-link');
        $root = Category::query()->create([
            'business_type' => BusinessType::Lodging->value, 'name' => 'Lodges', 'slug' => 'lodges', 'sort_order' => 4, 'is_active' => true,
        ]);
        $this->lodge = $this->storeIn(SellerStatus::Approved, $root, 'Lake Lodge');
        $this->row('lodging_settings', ['seller_id' => $this->lodge->id, 'check_in_time' => '12:00', 'check_out_time' => '11:00', 'cancel_window_hours' => 24]);
        $this->row('lodging_room_types', ['seller_id' => $this->lodge->id, 'name' => 'Lake View Room', 'price_per_night_paise' => 150000, 'max_guests' => 2, 'photos' => '[]', 'is_active' => true]);
    }

    public function test_a_store_card_opens_the_store_on_the_list_and_in_search(): void
    {
        $name = $this->store->store_name;

        foreach ([route('customer.stores'), route('customer.search', ['q' => $name, 'in' => 'store'])] as $page) {
            $card = $this->cardOf($page, $name);

            $this->assertOpens($this->shopUrl($this->store), $card);
            $this->assertSame(['Visit store ↗', 'Get Directions'], $this->otherControls($card));
        }
    }

    public function test_a_lodges_card_opens_the_lodge_and_keeps_book_now(): void
    {
        $card = $this->cardOf(route('customer.stores', ['in' => 'lodging']), 'Lake Lodge');

        $this->assertOpens($this->shopUrl($this->lodge), $card);
        $this->assertSame(['Book Now', 'Visit store ↗', 'Get Directions'], $this->otherControls($card));
        $book = $this->find($card, './/a[normalize-space()="Book Now"]')[0];
        $this->assertSame(route('customer.lodging.book', ['id' => $this->lodge->id]), $book->getAttribute('href'));
    }

    public function test_a_nearby_store_card_opens_what_view_details_opens(): void
    {
        $card = $this->cardOf(route('customer.places', ['type' => 'stores']), $this->store->store_name);

        $this->assertOpens(route('customer.place', ['id' => $this->store->id]), $card);
        $this->assertSame(['Get Directions', 'View details'], $this->otherControls($card));
    }

    public function test_a_nearby_card_opens_the_store_or_the_admins_place(): void
    {
        $hospital = $this->placeAt('City Hospital', [18.5204, 73.8567], $this->marketplaceCategory);
        $cards = [
            $this->store->store_name => route('customer.place', ['id' => $this->store->id]),
            'City Hospital' => route('customer.place.listed', ['id' => $hospital->id]),
        ];

        foreach ($cards as $name => $url) {
            $card = $this->cardOf(route('customer.places'), $name);

            $this->assertOpens($url, $card);
            $this->assertSame(['Get Directions', 'View details'], $this->otherControls($card));
            $this->get($url)->assertOk()->assertSeeText($name);
        }
    }

    public function test_a_favourite_opens_its_store_only_while_it_is_trading(): void
    {
        app(FavouriteStoreAction::class)->handle($this->customer, $this->store);
        $this->actingAs($this->customer);
        $page = route('customer.account.favourite-stores');

        $card = $this->cardOf($page, $this->store->store_name);
        $this->assertOpens($this->shopUrl($this->store), $card);
        $this->assertSame(['♥', 'Get Directions', 'Remove', 'Visit store'], $this->otherControls($card));

        $this->store->forceFill(['status' => SellerStatus::Suspended->value])->save();

        $card = $this->cardOf($page, $this->store->store_name);
        $this->assertSame([], $this->find($card, './/a'), 'A store that is not trading has no link.');
        $this->assertStringNotContainsString('card-opens', $card->getAttribute('class'));
        $this->assertSame(['♥', 'Remove'], $this->otherControls($card));
    }

    /** One link on the name covers the card; it holds no other control, and no second Tab stop opens the same page. */
    private function assertOpens(string $url, DOMElement $card): void
    {
        $this->assertStringContainsString('card-opens', $card->getAttribute('class'));
        $this->assertFalse($card->hasAttribute('onclick'));

        $links = $this->find($card, './/h3/a[@class="card-link"]');
        $this->assertCount(1, $links);
        $this->assertSame($url, $links[0]->getAttribute('href'));
        $this->assertSame([], $this->find($card, './/a//a | .//a//button | .//button//a'));

        $stops = array_filter(
            $this->find($card, './/a[not(@tabindex="-1")]'),
            static fn (DOMElement $link): bool => $link->getAttribute('href') === $url,
        );
        $this->assertCount(1, $stops, 'Tab stops once for the page the card opens.');
    }

    /** @return list<string> what the card's other links and buttons say, in order */
    private function otherControls(DOMElement $card): array
    {
        return array_map(
            static fn (DOMElement $control): string => trim($control->textContent),
            $this->find($card, './/a[not(@class="card-link")] | .//button'),
        );
    }

    private function cardOf(string $url, string $name): DOMElement
    {
        $html = $this->get($url)->assertOk()->getContent();
        $this->assertStringContainsString('.card-link:after{', $html, "The covering link has no style on {$url}");

        $page = new DOMDocument;
        // Html5 tags and Alpine's attributes are unknown to libxml.
        @$page->loadHTML('<?xml encoding="UTF-8">'.$html);
        $cards = $this->find($page->documentElement, '//article[.//h3[normalize-space()="'.$name.'"]]');
        $this->assertCount(1, $cards, "One card for {$name} on {$url}");

        return $cards[0];
    }

    /** @return list<DOMElement> */
    private function find(DOMElement $within, string $path): array
    {
        return array_values(iterator_to_array((new DOMXPath($within->ownerDocument))->query($path, $within)));
    }

    private function shopUrl(Seller $store): string
    {
        return route('customer.store', ['id' => $store->id]);
    }
}
