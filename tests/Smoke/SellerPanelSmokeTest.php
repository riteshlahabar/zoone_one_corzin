<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Seller\ToggleStoreOpenAction;
use App\Enums\SellerStatus;
use App\Enums\UserRole;
use App\Models\SellerWeeklyHour;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Seller\Store\Livewire\StoreShutter;
use Tests\Smoke\Concerns\BuildsASellerStore;
use Tests\TestCase;

/**
 * Who may reach the seller panel, and the shutter.
 *
 * The forms themselves are covered by SellerStoreFormsSmokeTest.
 *
 *   php artisan test --testsuite=Smoke
 */
final class SellerPanelSmokeTest extends TestCase
{
    use BuildsASellerStore, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildApprovedStore('smoke-panel');
    }

    /**
     * Every panel screen answers 200 for an approved seller. The list is the
     * whole panel on purpose: a screen added without being added here is a
     * screen nobody proved loads.
     */
    public function test_every_panel_screen_loads(): void
    {
        $this->actingAs($this->owner);

        $routes = [
            route('seller.dashboard'),
            route('seller.order.incoming'),
            route('seller.order.active'),
            route('seller.order.completed'),
            route('seller.item.index'),
            route('seller.item.create'),
            route('seller.item.stock'),
            route('seller.store.profile'),
            route('seller.store.timings'),
            route('seller.store.zone'),
            route('seller.payout.index'),
            route('seller.payout.statements'),
            route('seller.kyc'),
            route('seller.account'),
        ];

        foreach ($routes as $url) {
            $this->get($url)->assertOk();
        }
    }

    /**
     * A guest gets the panel's own login screen, not the framework's default
     * route('login'), which this app does not define.
     */
    public function test_guest_is_sent_to_the_seller_login_url(): void
    {
        $this->get(route('seller.store.profile'))->assertRedirect(route('seller.login'));
        $this->get(route('seller.dashboard'))->assertRedirect(route('seller.login'));
        $this->get('/seller/login')->assertOk();
    }

    /**
     * A store that may not trade reaches no trading screen — not its settings,
     * not its orders, not its catalog. EnsureSellerApproved gates the whole
     * group, so this is the test that proves the gate is on all of it.
     *
     * The Account screens are deliberately not in this list: they sit outside
     * the gate, and the case below proves they stay open.
     */
    public function test_a_store_that_cannot_trade_is_sent_to_its_status_page(): void
    {
        $this->store->forceFill(['status' => SellerStatus::Pending->value])->save();

        $this->actingAs($this->owner);

        $routes = [
            route('seller.dashboard'),
            route('seller.order.incoming'),
            route('seller.order.active'),
            route('seller.order.completed'),
            route('seller.item.index'),
            route('seller.item.create'),
            route('seller.item.stock'),
            route('seller.store.profile'),
            route('seller.store.timings'),
            route('seller.store.zone'),
            route('seller.payout.index'),
            route('seller.payout.statements'),
        ];

        // The account is approved; this store is not: Store Management says why.
        foreach ($routes as $url) {
            $this->get($url)->assertRedirect(route('seller.stores.index'));
        }
    }

    /**
     * KYC and the account profile are what a pending store is here to use, so
     * the approval gate must not close on them — approval waits on the very
     * uploads that screen collects.
     */
    public function test_a_store_that_cannot_trade_still_reaches_its_account_screens(): void
    {
        $this->store->forceFill(['status' => SellerStatus::Pending->value])->save();

        $this->actingAs($this->owner);

        $this->get(route('seller.kyc'))->assertOk();
        $this->get(route('seller.account'))->assertOk();
        $this->get(route('seller.status'))->assertOk();
    }

    public function test_a_customer_account_cannot_use_the_seller_panel(): void
    {
        $customer = User::query()->create([
            'name' => 'Smoke Customer',
            'email' => 'smoke-panel-customer@zooneone.test',
            'password' => 'password',
            'role' => UserRole::Customer,
            'is_active' => true,
        ]);

        $this->actingAs($customer)
            ->get(route('seller.store.profile'))
            ->assertRedirect(route('seller.login'));
    }

    public function test_the_shutter_flips_the_store_closed_and_open_again(): void
    {
        $this->assertTrue($this->store->is_open);

        $shutter = Livewire::actingAs($this->owner)->test(StoreShutter::class);

        $shutter->call('toggle');
        $this->assertFalse($this->store->refresh()->is_open);

        $shutter->call('toggle');
        $this->assertTrue($this->store->refresh()->is_open);
    }

    /** The shutter is a switch, not a licence: a suspended store stays shut. */
    public function test_a_suspended_store_cannot_open_itself(): void
    {
        $this->store->forceFill([
            'status' => SellerStatus::Suspended->value,
            'is_open' => false,
        ])->save();

        app(ToggleStoreOpenAction::class)->handle($this->store->refresh(), open: true);

        $this->assertFalse($this->store->refresh()->is_open);
    }

    /**
     * The trading badge is the window and the shutter together, so a store
     * inside its hours still reads Closed while the shutter is down.
     */
    public function test_the_trading_window_and_the_shutter_both_decide_open_now(): void
    {
        SellerWeeklyHour::query()->where('seller_id', $this->store->id)
            ->update(['opens_at' => '00:00:00', 'closes_at' => '23:59:59', 'is_closed' => false]);
        $this->store->forceFill(['is_open' => true])->save();

        $this->assertTrue($this->store->refresh()->isOpenNow());

        $this->store->forceFill(['is_open' => false])->save();

        $this->assertFalse($this->store->refresh()->isOpenNow());
    }
}
