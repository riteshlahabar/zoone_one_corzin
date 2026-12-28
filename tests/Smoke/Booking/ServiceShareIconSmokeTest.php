<?php

declare(strict_types=1);

namespace Tests\Smoke\Booking;

use App\Models\Item;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Smoke\Booking\Concerns\BooksSeveralServices;
use Tests\Smoke\Booking\Concerns\BuildsAServiceProvider;
use Tests\Smoke\Concerns\ReadsShareIcons;
use Tests\TestCase;

/**
 * The share icon of a service: on its cards, on "Similar services" and on its
 * own page. Products and food are ShareIconSmokeTest.
 *
 *   php artisan test --filter=ServiceShareIconSmokeTest
 */
final class ServiceShareIconSmokeTest extends TestCase
{
    use BooksSeveralServices;
    use BuildsAServiceProvider;
    use ReadsShareIcons;
    use RefreshDatabase;

    private Item $similar;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildServiceProvider('share-service');
        $this->similar = $this->addService('Kitchen Cleaning', $this->serviceCategory);
        $this->addPackage($this->similar, 'Only', '500', 60, 60);
    }

    public function test_a_guest_and_a_customer_see_it_on_every_service_card_and_on_its_page(): void
    {
        $this->assertSame(url('/services/'.$this->service->id), $this->service->publicUrl());

        foreach ($this->pages() as $page) {
            $this->assertShareIcon($page, $this->service);
        }

        $this->actingAs($this->customer);

        foreach ($this->pages() as $page) {
            $this->assertShareIcon($page, $this->service);
        }
    }

    public function test_a_hostile_name_stays_text(): void
    {
        $hostile = 'Deep"><script>alert(\'share\')</script>';
        $this->service->forceFill(['name' => $hostile])->save();

        foreach ($this->pages() as $page) {
            $this->assertShareIcon($page, $this->service);
            $this->get($page)->assertDontSee($hostile, false);
        }
    }

    /** @return list<string> every public page with this service's card, then its own page */
    private function pages(): array
    {
        return [
            route('customer.catalog', ['category' => 'home-cleaning']),
            route('customer.search', ['q' => 'Deep']),
            route('customer.store', ['id' => $this->store->id]),
            route('customer.services.show', ['id' => $this->similar->id]),
            route('customer.services.show', ['id' => $this->service->id]),
        ];
    }
}
