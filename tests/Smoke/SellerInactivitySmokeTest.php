<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\SellerStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Repositories\Contracts\SellerRepositoryContract;
use App\Support\IstDate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Admin\Seller\Livewire\SellerReview;
use Tests\Smoke\Concerns\BuildsASellerStore;
use Tests\TestCase;

/**
 * Automatic deactivation of a store nobody is running any more.
 *
 * The rule has four halves and each gets a test:
 *
 *   1. Using the panel stamps last_active_at — cheaply, not once per request.
 *   2. The nightly sweep deactivates an approved store idle for a month, and
 *      touches nothing else.
 *   3. A deactivated store stops trading, drops off the storefront and is
 *      told why on its own status screen.
 *   4. Only an admin brings it back, and only with a note saying what they
 *      verified. "Inactive" is never an admin button.
 *
 *   php artisan test --testsuite=Smoke
 */
final class SellerInactivitySmokeTest extends TestCase
{
    use BuildsASellerStore, RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildApprovedStore('smoke-inactivity');

        $this->admin = User::query()->create([
            'name' => 'Smoke Reviewer',
            'email' => 'smoke-inactivity-reviewer@zooneone.test',
            'password' => 'password',
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);
    }

    public function test_approval_starts_the_inactivity_clock(): void
    {
        $this->assertNotNull($this->store->last_active_at);
        $this->assertTrue($this->store->last_active_at->gte(IstDate::now()->subMinute()));
    }

    public function test_opening_the_panel_stamps_activity(): void
    {
        $this->idleFor(10);

        $this->actingAs($this->owner)->get(route('seller.dashboard'))->assertOk();

        $this->assertTrue(
            $this->store->refresh()->last_active_at->gte(IstDate::now()->subMinute()),
            'A panel page load must refresh last_active_at.',
        );
    }

    /** A seller working all evening must not cost one write per request. */
    public function test_a_fresh_stamp_is_not_rewritten(): void
    {
        $fresh = IstDate::now()->subMinutes(2);
        $this->store->forceFill(['last_active_at' => $fresh])->save();

        $this->actingAs($this->owner)->get(route('seller.dashboard'))->assertOk();

        $this->assertSame(
            $fresh->format('Y-m-d H:i:s'),
            $this->store->refresh()->last_active_at->format('Y-m-d H:i:s'),
        );
    }

    public function test_the_sweep_deactivates_a_store_idle_for_a_month(): void
    {
        $this->idleFor(31);

        $this->artisan('sellers:deactivate-inactive')->assertSuccessful();

        $this->store->refresh();

        $this->assertSame(SellerStatus::Inactive, $this->store->status);
        $this->assertFalse($this->store->status->canTrade());
        $this->assertStringContainsString('not used for 30 days', (string) $this->store->status_reason);

        // Nobody decided it, so no admin is stamped on it.
        $this->assertNull($this->store->status_changed_by);
        $this->assertNotNull($this->store->status_changed_at);
    }

    public function test_a_store_used_inside_the_window_is_left_alone(): void
    {
        $this->idleFor(29);

        $this->artisan('sellers:deactivate-inactive')->assertSuccessful();

        $this->assertSame(SellerStatus::Approved, $this->store->refresh()->status);
    }

    /** A suspended or rejected store is already out of trading; leave its row be. */
    public function test_the_sweep_only_touches_approved_stores(): void
    {
        $this->store->forceFill([
            'status' => SellerStatus::Suspended->value,
            'last_active_at' => IstDate::now()->subDays(90),
        ])->save();

        $this->artisan('sellers:deactivate-inactive')->assertSuccessful();

        $this->assertSame(SellerStatus::Suspended, $this->store->refresh()->status);
    }

    public function test_a_dry_run_reports_without_changing_anything(): void
    {
        $this->idleFor(40);

        $this->artisan('sellers:deactivate-inactive --dry-run')
            ->expectsOutputToContain('Smoke Kitchen')
            ->assertSuccessful();

        $this->assertSame(SellerStatus::Approved, $this->store->refresh()->status);
    }

    public function test_a_deactivated_store_stops_trading_and_is_told_why(): void
    {
        $this->deactivate();

        $this->actingAs($this->owner);

        $this->get(route('seller.item.index'))->assertRedirect(route('seller.stores.index'));
        $this->get(route('seller.stores.index'))
            ->assertOk()
            ->assertSee('Inactive')
            ->assertSee('was not used for a month', false);

        // And it is gone from the storefront, which only lists approved stores.
        $this->assertCount(0, app(SellerRepositoryContract::class)->publiclyListedStores(10));
    }

    /** KYC stays reachable: it is how a store proves itself before coming back. */
    public function test_a_deactivated_store_still_reaches_its_account_screens(): void
    {
        $this->deactivate();

        $this->actingAs($this->owner);

        $this->get(route('seller.kyc'))->assertOk();
        $this->get(route('seller.account'))->assertOk();
    }

    public function test_reactivation_needs_a_note_and_restores_trading(): void
    {
        $this->deactivate();
        $this->idleFor(31);

        Livewire::actingAs($this->admin)
            ->test(SellerReview::class, ['id' => $this->store->id])
            ->assertSee('Reactivate after verifying')
            ->call('askFor', 'reactivate')
            ->set('reason', 'too short')
            ->call('confirmDecision')
            ->assertHasErrors(['reason' => 'min'])
            ->set('reason', 'Spoke to the owner on 08-12-2026; the store is open and stock is current.')
            ->call('confirmDecision')
            ->assertHasNoErrors();

        $this->store->refresh();

        $this->assertSame(SellerStatus::Approved, $this->store->status);
        $this->assertSame($this->admin->id, $this->store->status_changed_by);
        $this->assertStringContainsString('Spoke to the owner', (string) $this->store->status_reason);

        // The clock restarts, so the next sweep cannot take it straight back.
        $this->assertTrue($this->store->last_active_at->gte(IstDate::now()->subMinute()));

        $this->artisan('sellers:deactivate-inactive')->assertSuccessful();
        $this->assertSame(SellerStatus::Approved, $this->store->refresh()->status);
    }

    /** Deactivation is the sweep's call, so it is never offered as a button. */
    public function test_inactive_is_not_an_admin_decision(): void
    {
        $this->assertContains(SellerStatus::Inactive, SellerStatus::Approved->allowedTransitions());
        $this->assertNotContains(SellerStatus::Inactive, SellerStatus::Approved->adminTransitions());

        Livewire::actingAs($this->admin)
            ->test(SellerReview::class, ['id' => $this->store->id])
            ->call('askFor', 'inactive')
            ->assertSet('pendingDecision', null);
    }

    private function idleFor(int $days): void
    {
        $this->store->forceFill(['last_active_at' => IstDate::now()->subDays($days)])->save();
    }

    private function deactivate(): void
    {
        $this->idleFor(45);

        $this->artisan('sellers:deactivate-inactive')->assertSuccessful();

        $this->store->refresh();
    }
}
