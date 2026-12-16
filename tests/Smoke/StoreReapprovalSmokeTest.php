<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Seller\SuspendSellerAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Admin\Seller\Livewire\SellerReview;
use Modules\Seller\Store\Livewire\StoreShutter;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\TestCase;

/**
 * Suspending and approving a store again: the seller's own open / closed
 * switch survives, and the admin is told what customers will really see.
 *
 *   php artisan test --filter=StoreReapprovalSmokeTest
 */
final class StoreReapprovalSmokeTest extends TestCase
{
    use BuildsACustomerBasket, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('reapproval');
    }

    public function test_an_open_store_comes_back_open(): void
    {
        $this->suspend();
        $this->assertFalse($this->store->refresh()->isOpenNow(), 'A suspended store never trades.');
        $this->get(route('customer.store', ['id' => $this->store->id]))->assertNotFound();

        $this->approveAgain('can now trade');

        $this->assertTrue($this->store->refresh()->isOpenNow());
    }

    public function test_a_closed_store_comes_back_closed_and_both_sides_are_told(): void
    {
        $this->store->update(['is_open' => false]);
        $this->suspend();
        $this->approveAgain('Closed now');

        $this->assertFalse($this->store->refresh()->is_open);

        Livewire::actingAs($this->owner)->test(StoreShutter::class)
            ->assertSee('Your store is closed.')
            ->call('toggle')
            ->assertDontSee('Your store is closed.');
    }

    public function test_an_unpublished_store_is_not_said_to_trade(): void
    {
        $this->store->forceFill(['is_published' => false])->save();
        $this->suspend();
        $this->approveAgain('until the seller publishes it');
    }

    public function test_the_review_shows_the_whole_address_in_order(): void
    {
        $this->store->update([
            'address_line' => 'Shop 4, Rose Plaza', 'address_line_2' => 'Koregaon Park',
            'landmark' => 'Opposite City Bank', 'city' => 'Pune', 'state' => 'Maharashtra', 'pincode' => '411001',
        ]);

        $this->actingAs($this->marketplaceAdmin)->get(route('admin.seller.review', ['id' => $this->store->id]))
            ->assertOk()
            ->assertSeeInOrder([
                'Address', 'Shop 4, Rose Plaza', 'Area / locality', 'Koregaon Park', 'City / village', 'Pune',
                'Landmark', 'Opposite City Bank', 'State', 'Maharashtra', 'Pincode', '411001',
            ]);
    }

    public function test_the_admin_store_screens_use_plain_words(): void
    {
        $this->actingAs($this->marketplaceAdmin);

        foreach (['admin.seller.zone', 'admin.seller.commission'] as $route) {
            $this->get(route($route, ['id' => $this->store->id]))->assertOk()
                ->assertDontSee('decimal(10,7)')->assertDontSee('fleet')
                ->assertDontSee('basis points')->assertDontSee('bps')->assertDontSee('ertical default');
        }

        $this->get(route('admin.commission.create'))->assertOk()->assertDontSee('basis points')->assertDontSee('on this vertical');
    }

    private function suspend(): void
    {
        app(SuspendSellerAction::class)->handle($this->store->refresh(), 'Complaints under review.', $this->marketplaceAdmin);
    }

    private function approveAgain(string $said): void
    {
        Livewire::actingAs($this->marketplaceAdmin)->test(SellerReview::class, ['id' => $this->store->id])->call('approve');

        $this->assertStringContainsString($said, (string) session('success'));
    }
}
