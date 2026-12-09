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

    public function test_a_customer_gets_the_account_dropdown_not_sign_in(): void
    {
        $this->actingAs($this->customer)->get('/')
            ->assertOk()
            ->assertSee('id="acctmenu"', false)
            ->assertSee(route('customer.account.dashboard'), false)
            ->assertSee(route('customer.logout'), false)
            ->assertDontSee(route('customer.login'), false);
    }

    public function test_a_guest_sees_sign_in_and_become_a_seller(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee(route('customer.login'), false)
            ->assertSee(route('seller.register'), false)
            ->assertDontSee('id="acctmenu"', false);
    }

    public function test_a_seller_or_admin_gets_their_panel_link_and_stays_signed_in(): void
    {
        foreach ([$this->owner, $this->marketplaceAdmin] as $user) {
            $this->actingAs($user)->get('/')
                ->assertOk()
                ->assertDontSee('<span class="welcome">', false)
                ->assertDontSee(route('customer.login'), false)
                ->assertSee(route($user->role->homeRoute()), false)
                ->assertSee('My panel');

            $this->assertAuthenticatedAs($user);
        }
    }

    public function test_a_signed_in_user_on_a_guest_page_goes_to_their_own_home(): void
    {
        foreach ([$this->customer, $this->owner, $this->marketplaceAdmin] as $user) {
            foreach (['/login', '/seller/register', '/seller/login'] as $path) {
                $this->actingAs($user)->get($path)
                    ->assertRedirect(route($user->role->homeRoute()));
            }
        }
    }
}
