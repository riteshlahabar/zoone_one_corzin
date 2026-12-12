<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Seller\ReactivateSellerAction;
use App\Enums\SellerStatus;
use App\Models\Seller;
use App\Support\IstDate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Admin\Seller\Livewire\InactiveSellerList;
use Tests\Smoke\Concerns\BuildsAnOrder;
use Tests\Smoke\Concerns\ReadsAnExport;
use Tests\TestCase;

/**
 * Sellers → Deactivated: the admin sees which stores the inactivity sweep
 * took out of trading (when, by whom, why) and which it will take next.
 *
 *   php artisan test --testsuite=Smoke --filter=AdminInactiveSellersSmokeTest
 */
final class AdminInactiveSellersSmokeTest extends TestCase
{
    use BuildsAnOrder, ReadsAnExport, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildOrderFixture('smoke-inactive-sellers');
    }

    private function goQuiet(Seller $store, int $days): void
    {
        $store->forceFill(['last_active_at' => IstDate::now()->subDays($days)])->save();
    }

    public function test_the_screen_is_admin_only(): void
    {
        $this->actingAs($this->marketplaceAdmin)->get(route('admin.seller.inactive'))->assertOk();
        $this->actingAs($this->owner)->get(route('admin.seller.inactive'))->assertForbidden();

        auth()->logout();
        $this->get(route('admin.seller.inactive'))->assertRedirect(route('admin.login'));
    }

    public function test_a_store_the_sweep_deactivated_is_listed_with_who_and_when(): void
    {
        $this->goQuiet($this->store, 40);
        $this->artisan('sellers:deactivate-inactive')->assertSuccessful();
        $this->assertSame(SellerStatus::Inactive, $this->store->refresh()->status);

        $this->actingAs($this->marketplaceAdmin);

        Livewire::test(InactiveSellerList::class)
            ->assertSee('Smoke Kitchen')
            ->assertSee('System (inactivity sweep)')
            ->assertSee(IstDate::date($this->store->status_changed_at))
            ->assertSee('40');

        $csv = $this->csvFrom(Livewire::test(InactiveSellerList::class)->call('export', 'csv'));
        $this->assertStringContainsString('Smoke Kitchen', $csv);
        $this->assertStringContainsString('Deactivated automatically', $csv);

        // The sidebar points at it, with a count.
        $html = $this->get(route('admin.dashboard'))->getContent();
        $this->assertStringContainsString(route('admin.seller.inactive'), $html);
    }

    public function test_reactivated_and_active_stores_are_not_listed(): void
    {
        $this->goQuiet($this->store, 40);
        $this->artisan('sellers:deactivate-inactive')->assertSuccessful();
        app(ReactivateSellerAction::class)->handle($this->store->refresh(), 'KYC re-checked by phone call.', $this->marketplaceAdmin);

        $this->actingAs($this->marketplaceAdmin);
        Livewire::test(InactiveSellerList::class)->assertDontSee('Smoke Kitchen');
    }

    public function test_the_at_risk_view_lists_stores_the_sweep_reaches_within_a_week(): void
    {
        $rival = $this->makeRivalStore('smoke-inactive-sellers');
        $this->goQuiet($this->store, 26);  // 4 days from the 30-day limit
        $this->goQuiet($rival, 5);         // nowhere near it

        $this->actingAs($this->marketplaceAdmin);

        Livewire::test(InactiveSellerList::class)
            ->call('showScope', 'at-risk')
            ->assertSee('Sellers about to be deactivated')
            ->assertSee('Smoke Kitchen')
            ->assertDontSee('Rival Kitchen')
            ->assertSee(IstDate::date($this->store->refresh()->last_active_at->copy()->addDays(30)));

        // An unknown scope falls back to the deactivated list.
        Livewire::test(InactiveSellerList::class)
            ->call('showScope', 'everything')
            ->assertSee('Deactivated sellers');
    }

    /** Point 61: the vendor list offers only the decisions the store's status allows, and opens the reason box. */
    public function test_the_vendor_list_shows_actions_by_status(): void
    {
        $this->actingAs($this->marketplaceAdmin);

        $html = Livewire::test(\Modules\Admin\Seller\Livewire\SellerList::class)->html();
        $this->assertStringContainsString('crud-row-action-suspend', $html);
        $this->assertStringNotContainsString('crud-row-action-approve', $html);
        $this->assertStringNotContainsString('crud-row-action-reactivate', $html);
        $this->assertStringContainsString($this->owner->email, $html);

        Livewire::test(\Modules\Admin\Seller\Livewire\SellerList::class)
            ->call('rowAction', 'suspend', $this->store->id)
            ->assertRedirect(route('admin.seller.review', ['id' => $this->store->id, 'decide' => 'suspend']));

        $this->get(route('admin.seller.review', ['id' => $this->store->id, 'decide' => 'suspend']))
            ->assertOk()->assertSee('Confirm suspend');
    }
}
