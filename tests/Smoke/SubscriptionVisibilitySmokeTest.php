<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Cart\AddToCartAction;
use App\Actions\Subscription\ActivateSubscriptionAction;
use App\Actions\Subscription\Data\SubscriptionPlanData;
use App\Actions\Subscription\RequestSubscriptionAction;
use App\Actions\Subscription\SaveSubscriptionPlanAction;
use App\Exceptions\CartLineDeniedException;
use App\Models\Item;
use App\Models\SellerSubscription;
use App\Models\SubscriptionPlan;
use App\Repositories\Contracts\ItemRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Smoke\Concerns\BuildsAnOrder;
use Tests\TestCase;

/**
 * Decided 09-12-2026: an expired plan hides the store and everything in it.
 * Once a plan is offered, a store without a running plan vanishes from the
 * storefront and cannot be bought from; its owner can still reach the panel.
 *
 *   php artisan test --testsuite=Smoke --filter=SubscriptionVisibilitySmokeTest
 */
final class SubscriptionVisibilitySmokeTest extends TestCase
{
    use BuildsAnOrder, RefreshDatabase;

    private Item $item;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildOrderFixture('smoke-plan-visibility');
        $this->item = $this->makePublishedItem('Paneer roll');
    }

    private function plan(): SubscriptionPlan
    {
        return app(SaveSubscriptionPlanAction::class)->handle(SubscriptionPlanData::fromArray([
            'name' => 'Starter', 'price_rupees' => '499', 'duration_days' => 30, 'is_active' => true,
        ]));
    }

    private function subscribe(SubscriptionPlan $plan): SellerSubscription
    {
        $request = app(RequestSubscriptionAction::class)->handle($this->store, $plan, 'UTR123456', $this->owner);

        return app(ActivateSubscriptionAction::class)->handle($request, $this->marketplaceAdmin);
    }

    private function storeIsListed(): bool
    {
        return app(SellerRepositoryContract::class)->findPubliclyListed((int) $this->store->id) !== null;
    }

    private function itemIsListed(): bool
    {
        return app(ItemRepositoryContract::class)->findPubliclyListed((int) $this->item->id) !== null;
    }

    public function test_with_no_plans_offered_nothing_is_hidden(): void
    {
        $this->assertTrue($this->storeIsListed());
        $this->assertTrue($this->itemIsListed());
        $this->get(route('customer.item', $this->item->id))->assertOk();
    }

    public function test_a_store_without_a_running_plan_disappears(): void
    {
        $this->plan();

        $this->assertFalse($this->storeIsListed());
        $this->assertFalse($this->itemIsListed());
        $this->get(route('customer.item', $this->item->id))->assertNotFound();
        $this->get(route('customer.store', $this->store->id))->assertNotFound();

        $this->expectException(CartLineDeniedException::class);
        app(AddToCartAction::class)->handle($this->customer, $this->item);
    }

    public function test_a_running_plan_shows_it_and_expiry_hides_it_again(): void
    {
        $subscription = $this->subscribe($this->plan());

        $this->assertTrue($this->storeIsListed());
        $this->assertTrue($this->itemIsListed());
        app(AddToCartAction::class)->handle($this->customer, $this->item);

        // Requirement 6.14: still listed during the grace period (3 days by default).
        $subscription->forceFill(['starts_at' => now()->subDays(31), 'ends_at' => now()->subDay()])->save();
        $this->assertTrue($this->storeIsListed());

        // After the grace period: no sweep needed, the dates decide.
        $subscription->forceFill(['starts_at' => now()->subDays(35), 'ends_at' => now()->subDays(4)])->save();

        $this->assertFalse($this->storeIsListed());
        $this->assertFalse($this->itemIsListed());
        $this->get(route('customer.item', $this->item->id))->assertNotFound();
    }

    public function test_an_expired_owner_can_still_reach_the_panel_to_renew(): void
    {
        $this->plan();

        $this->actingAs($this->owner)->get(route('seller.subscription.index'))
            ->assertOk()
            ->assertSee('Your store is hidden from customers');

        $this->actingAs($this->owner)->get(route('seller.dashboard'))
            ->assertOk()
            ->assertSee('Your store is hidden from customers.');
    }
}
