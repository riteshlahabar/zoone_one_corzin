<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Models\Item;
use App\Support\CustomerLocation;
use Database\Seeders\PincodeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Smoke\Booking\Concerns\BuildsAServiceProvider;
use Tests\TestCase;

/** Services in the header search. The rest is CustomerSearchSmokeTest. */
final class CustomerSearchServiceSmokeTest extends TestCase
{
    use BuildsAServiceProvider;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildServiceProvider('search-service');
    }

    public function test_a_service_is_found_by_name_and_category_and_opens_its_page(): void
    {
        $url = route('customer.services.show', ['id' => $this->service->id]);

        foreach (['deep home', 'Home Cleaning', 'marketplace service'] as $term) {
            $this->get(route('customer.search', ['q' => $term, 'in' => 'service']))
                ->assertOk()
                ->assertSeeText('Deep Home Cleaning')
                ->assertSeeText('Book Now')
                ->assertSee($url, false);
        }

        $this->get($url)->assertOk();
        $this->get(route('customer.search', ['q' => 'deep home', 'in' => 'product']))->assertDontSeeText('Deep Home Cleaning');
    }

    public function test_a_service_its_page_would_refuse_is_left_out(): void
    {
        Item::query()->where('parent_item_id', $this->service->id)->update(['is_in_stock' => false]);

        $this->get(route('customer.services.show', ['id' => $this->service->id]))->assertNotFound();
        $this->get(route('customer.search', ['q' => 'deep home']))->assertDontSeeText('Deep Home Cleaning');
    }

    public function test_the_chosen_location_narrows_services(): void
    {
        $this->seed(PincodeSeeder::class);

        $this->withSession([CustomerLocation::SESSION_KEY => '411001'])
            ->get(route('customer.search', ['q' => 'deep home']))->assertSeeText('Deep Home Cleaning');
        $this->withSession([CustomerLocation::SESSION_KEY => '110001'])
            ->get(route('customer.search', ['q' => 'deep home']))->assertDontSeeText('Deep Home Cleaning');
    }
}
