<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Cart\AddToCartAction;
use App\Exceptions\CartLineDeniedException;
use App\Models\Item;
use App\Repositories\Contracts\ItemRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\TestCase;

/**
 * KYC is compulsory: an approved store whose papers are not all verified
 * (e.g. one approved before the rule) stops trading until they are.
 */
final class KycTradingGateSmokeTest extends TestCase
{
    use BuildsACustomerBasket;
    use RefreshDatabase;

    private Item $item;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('kyc-gate');
        $this->item = $this->makePublishedItem('Rice', '60');
    }

    public function test_a_verified_store_trades_normally(): void
    {
        $this->assertNotNull(app(ItemRepositoryContract::class)->findPubliclyListed((int) $this->item->id));
        $this->actingAs($this->owner)->get(route('seller.dashboard'))->assertOk();
    }

    public function test_an_unverified_paper_takes_the_store_off_the_storefront(): void
    {
        $this->store->documents()->first()->forceFill(['verified_at' => null])->save();

        $this->assertNull(app(ItemRepositoryContract::class)->findPubliclyListed((int) $this->item->id));
        $this->assertNull(app(SellerRepositoryContract::class)->findPubliclyListed((int) $this->store->id));
    }

    public function test_its_items_cannot_go_in_a_basket(): void
    {
        $this->store->documents()->delete();

        $this->expectException(CartLineDeniedException::class);

        app(AddToCartAction::class)->handle($this->customer, $this->item->fresh(), 1);
    }

    public function test_the_panel_sends_the_seller_to_finish_kyc(): void
    {
        $this->store->documents()->delete();

        $this->actingAs($this->owner)
            ->get(route('seller.dashboard'))
            ->assertRedirect(route('seller.status'));

        $this->actingAs($this->owner)
            ->get(route('seller.status'))
            ->assertOk()
            ->assertSeeText('Complete your KYC verification to create your first store and start selling on our marketplace.');

        $this->actingAs($this->owner)->get(route('seller.kyc'))->assertOk();
    }
}
