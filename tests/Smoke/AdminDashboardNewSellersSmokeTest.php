<?php

declare(strict_types=1);

namespace Tests\Smoke;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Smoke\Concerns\BuildsAnOrder;
use Tests\TestCase;

/** php artisan test --testsuite=Smoke --filter=AdminDashboardNewSellersSmokeTest */
final class AdminDashboardNewSellersSmokeTest extends TestCase
{
    use BuildsAnOrder, RefreshDatabase;

    public function test_the_dashboard_lists_newly_registered_sellers(): void
    {
        $this->buildOrderFixture('dash-new');
        $rival = $this->makeRivalStore('dash-rival');

        $this->actingAs($this->marketplaceAdmin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Newly registered sellers')
            ->assertSee($this->store->store_name)
            ->assertSee($rival->store_name)
            ->assertSee(route('admin.seller.review', ['id' => $rival->id]), false);
    }
}
