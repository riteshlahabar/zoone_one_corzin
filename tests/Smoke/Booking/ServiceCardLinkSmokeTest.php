<?php

declare(strict_types=1);

namespace Tests\Smoke\Booking;

use DOMElement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Smoke\Booking\Concerns\BuildsAServiceProvider;
use Tests\Smoke\Concerns\ReadsCardLinks;
use Tests\TestCase;

/**
 * A provider card on /services and /services/category/{category} opens the
 * shop's page wherever it is clicked, and the controls inside keep their jobs.
 *
 *   php artisan test --filter=ServiceCardLinkSmokeTest
 */
final class ServiceCardLinkSmokeTest extends TestCase
{
    use BuildsAServiceProvider;
    use ReadsCardLinks;
    use RefreshDatabase;

    private const ROW = ['Deep Home Cleaning', 'Save to wishlist', 'Share Deep Home Cleaning', 'Add', 'Book Now'];

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildServiceProvider('service-card');
        $this->actingAs($this->customer);
    }

    public function test_a_card_of_the_directory_opens_the_shop(): void
    {
        $card = $this->cardOf(route('customer.services'), $this->store->store_name);

        $this->assertOpens($this->shopUrl(), $card);
        $this->assertSame([...self::ROW, 'View services', 'Get Directions'], $this->otherControls($card));
        $this->assertRowOpensTheService($card);
    }

    public function test_a_card_of_a_category_opens_the_shop_and_select_provider_starts_the_booking(): void
    {
        $page = route('customer.services.category', ['category' => 'home-cleaning']);
        $card = $this->cardOf($page, $this->store->store_name);

        $this->assertOpens($this->shopUrl(), $card);
        $this->assertSame(['Get Directions', 'Select provider', ...self::ROW], $this->otherControls($card));
        $this->assertRowOpensTheService($card);

        $select = $this->find($card, './/a[normalize-space()="Select provider"]')[0];
        $this->assertSame(route('customer.book', ['id' => $this->service->id]), $select->getAttribute('href'));
    }

    /** A second tap on a busy Book Now stays on its buttons, not on the card's link below them. */
    public function test_the_buttons_of_a_row_lie_above_the_cards_link(): void
    {
        foreach ([route('customer.services'), route('customer.services.category', ['category' => 'home-cleaning'])] as $page) {
            $this->get($page)->assertOk()->assertSee('.svcrow .cardbtns{position:relative;z-index:1}', false);
        }
    }

    private function assertRowOpensTheService(DOMElement $card): void
    {
        $name = $this->find($card, './/li//a[normalize-space()="Deep Home Cleaning"]')[0];
        $this->assertSame($this->service->publicUrl(), $name->getAttribute('href'));
    }

    private function shopUrl(): string
    {
        return route('customer.store', ['id' => $this->store->id]);
    }
}
