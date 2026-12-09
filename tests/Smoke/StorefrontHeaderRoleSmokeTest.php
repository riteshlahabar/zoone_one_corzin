<?php

declare(strict_types=1);

namespace Tests\Smoke;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Smoke\Concerns\BuildsAnOrder;
use Tests\TestCase;

/**
 * Only a customer is "signed in" on the storefront. A seller or admin shares
 * the session guard but sees the guest header there and keeps their panel.
 *
 *   php artisan test --testsuite=Smoke --filter=StorefrontHeaderRoleSmokeTest
 */
final class StorefrontHeaderRoleSmokeTest extends TestCase
{
    use BuildsAnOrder, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildOrderFixture('header-role');
    }

    public function test_a_customer_is_welcomed(): void
    {
        $this->actingAs($this->customer)->get('/')
            ->assertOk()
            ->assertSee('Welcome')
            ->assertSee(route('customer.orders'), false);
    }

    public function test_a_seller_or_admin_sees_the_guest_header_and_stays_signed_in(): void
    {
        foreach ([$this->owner, $this->marketplaceAdmin] as $user) {
            $this->actingAs($user)->get('/')
                ->assertOk()
                ->assertDontSee('<span class="welcome">', false)
                ->assertSee(route('customer.login'), false);

            $this->assertAuthenticatedAs($user);
        }
    }
}
