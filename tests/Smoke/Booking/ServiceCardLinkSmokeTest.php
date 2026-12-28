<?php

declare(strict_types=1);

namespace Tests\Smoke\Booking;

use DOMElement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Smoke\Booking\Concerns\BuildsAServiceProvider;
use Tests\Smoke\Concerns\ReadsCardLinks;
use Tests\TestCase;

/**
 * A service's card on /services and /services/category/{category} opens the
 * service's page wherever it is clicked, and the controls inside keep their jobs.
 *
 *   php artisan test --filter=ServiceCardLinkSmokeTest
 */
final class ServiceCardLinkSmokeTest extends TestCase
{
    use BuildsAServiceProvider;
    use ReadsCardLinks;
    use RefreshDatabase;

    private const ICONS = ['Save to wishlist', 'Share Deep Home Cleaning'];

    private const BUTTONS = ['Add', 'Book Now'];

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildServiceProvider('service-card');
        $this->actingAs($this->customer);
    }

    public function test_a_card_of_the_directory_opens_the_service(): void
    {
        $card = $this->cardOf(route('customer.services'), 'Deep Home Cleaning');

        $this->assertOpens($this->service->publicUrl(), $card);
        $this->assertSame([...self::ICONS, 'Smoke Kitchen', ...self::BUTTONS, 'Get Directions'], $this->otherControls($card));
        $this->assertShopsNameOpensTheShop($card);
    }

    public function test_a_card_of_a_category_opens_the_service(): void
    {
        $card = $this->cardOf(route('customer.services.category', ['category' => 'home-cleaning']), 'Deep Home Cleaning');

        $this->assertOpens($this->service->publicUrl(), $card);
        $this->assertSame(['Smoke Kitchen', 'Get Directions', ...self::ICONS, ...self::BUTTONS], $this->otherControls($card));
        $this->assertShopsNameOpensTheShop($card);
    }

    /** A second tap on a busy Book Now stays on its buttons, not on the card's link below them. */
    public function test_the_buttons_lie_above_the_cards_link(): void
    {
        foreach ([route('customer.services'), route('customer.services.category', ['category' => 'home-cleaning'])] as $page) {
            $this->get($page)->assertOk()->assertSee('.card-opens .cardbtns{position:relative;z-index:1}', false);
        }
    }

    private function assertShopsNameOpensTheShop(DOMElement $card): void
    {
        $name = $this->find($card, './/a[normalize-space()="Smoke Kitchen"]')[0];
        $this->assertSame(route('customer.store', ['id' => $this->store->id]), $name->getAttribute('href'));
    }
}
