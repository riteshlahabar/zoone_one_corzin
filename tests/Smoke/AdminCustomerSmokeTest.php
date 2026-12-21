<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Customer\AllowCustomerSignInAction;
use App\Enums\RefundRequestStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Repositories\Contracts\CustomerRepositoryContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Exceptions\MethodNotFoundException;
use Livewire\Livewire;
use Modules\Admin\Customer\Livewire\CustomerDetail;
use Modules\Admin\Customer\Livewire\CustomerList;
use RuntimeException;
use Tests\Smoke\Concerns\BuildsAReturnHistory;
use Tests\Smoke\Concerns\ReadsAnExport;
use Tests\TestCase;

/**
 * Menu 9 — customer accounts, their order history and returns.
 *
 * What is worth a test each:
 *
 *   1. Only customer accounts are listed or reachable — a seller's id is a 404.
 *   2. Nobody can be blocked, and an account blocked earlier can be let back in.
 *   3. The history a customer sees and the one admin sees are the same rows.
 *   4. Delivered spend counts delivered orders and nothing else.
 *
 *   php artisan test --testsuite=Smoke
 */
final class AdminCustomerSmokeTest extends TestCase
{
    use BuildsAReturnHistory;
    use ReadsAnExport;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildOrderFixture('smoke-admin-customer');
        $this->item = $this->makePublishedItem();
        $this->actingAs($this->marketplaceAdmin);
    }

    public function test_the_customer_screens_load(): void
    {
        $this->get(route('admin.customer.index'))->assertOk();
        $this->get(route('admin.customer.show', ['id' => $this->customer->id]))->assertOk();
    }

    public function test_a_guest_and_a_non_admin_cannot_reach_them(): void
    {
        auth()->logout();
        $this->get(route('admin.customer.index'))->assertRedirect(route('admin.login'));

        $this->actingAs($this->customer)
            ->get(route('admin.customer.index'))
            ->assertForbidden();
    }

    /**
     * The scoping that matters: this screen can act on an account, so a seller's
     * or an admin's id must not resolve here at all.
     */
    public function test_only_a_customer_account_is_reachable(): void
    {
        $this->get(route('admin.customer.show', ['id' => $this->owner->id]))->assertNotFound();
        $this->get(route('admin.customer.show', ['id' => $this->marketplaceAdmin->id]))->assertNotFound();
        $this->get(route('admin.customer.show', ['id' => 9999]))->assertNotFound();
    }

    public function test_the_list_shows_customers_and_no_other_role(): void
    {
        Livewire::test(CustomerList::class)
            ->assertSee($this->customer->email)
            ->assertDontSee($this->marketplaceAdmin->email)
            ->assertDontSee($this->owner->email);
    }

    /** Delivered spend is delivered orders only, or it disagrees with settlement. */
    public function test_delivered_spend_counts_delivered_orders_only(): void
    {
        $delivered = $this->makePlacedOrder([[$this->item, 2]]);
        $this->walkToDelivered($delivered);

        // A second order left mid-flight must not be counted as money spent.
        $this->makePlacedOrder([[$this->item, 1]]);

        $row = app(CustomerRepositoryContract::class)
            ->listQuery()
            ->whereKey($this->customer->id)
            ->firstOrFail();

        $this->assertSame(2, (int) $row->orders_count);
        $this->assertSame(
            (int) $delivered->refresh()->grand_total_paise,
            (int) $row->delivered_total_paise,
        );
    }

    /** Same method as the customer's own screen, so the two cannot disagree. */
    public function test_the_history_is_this_customers_orders_and_nobody_elses(): void
    {
        $theirs = $this->makePlacedOrder([[$this->item, 1]]);
        $strangers = $this->makeStrangersOrder();

        Livewire::test(CustomerDetail::class, ['id' => $this->customer->id])
            ->assertSee($theirs->order_number)
            ->assertDontSee($strangers->order_number);
    }

    /** Owner's rule 16-12-2026: no button, no method and no property switches sign-in off. */
    public function test_a_customer_cannot_be_blocked_even_by_a_tampered_call(): void
    {
        $page = Livewire::test(CustomerDetail::class, ['id' => $this->customer->id])
            ->assertDontSee('Block this customer')
            ->assertDontSee('Allow sign-in again');

        foreach (['blockCustomer', 'setAccess', 'unblockCustomer'] as $method) {
            try {
                $page->call($method, false);
                $this->fail("{$method} can still be called.");
            } catch (MethodNotFoundException) {
                $this->assertTrue($this->customer->refresh()->canSignIn());
            }
        }

        $page->call('allowSignIn');
        $this->assertTrue($this->customer->refresh()->canSignIn());
    }

    public function test_a_previously_blocked_customer_is_allowed_again(): void
    {
        $this->customer->forceFill(['is_active' => false])->save();

        // Still refused until admin acts: the sign-in checks are unchanged.
        $this->actingAs($this->customer)->get(route('customer.account'))->assertRedirect(route('customer.login'));
        $this->assertGuest();

        $this->actingAs($this->marketplaceAdmin);
        Livewire::test(CustomerDetail::class, ['id' => $this->customer->id])
            ->assertSee('Allow sign-in again')
            ->call('allowSignIn')
            ->assertSee('can sign in again')
            ->assertDontSee('Allow sign-in again');

        $this->actingAs($this->customer->refresh())->get(route('customer.account'))->assertOk();
    }

    /** The floor under the screen: the Action refuses any other role itself. */
    public function test_the_action_refuses_a_seller_or_an_admin_account(): void
    {
        foreach ([$this->owner, $this->marketplaceAdmin] as $account) {
            $account->forceFill(['is_active' => false])->save();

            try {
                app(AllowCustomerSignInAction::class)->handle($account);
                $this->fail('A non-customer account was changed through the customer action.');
            } catch (RuntimeException) {
                $this->assertFalse($account->refresh()->canSignIn());
            }
        }
    }

    public function test_the_returns_of_every_store_and_the_run_are_shown(): void
    {
        $rival = $this->makeRivalStore('smoke-admin-customer');
        $this->returnsInARow(2, newest: 10, store: $rival);
        $open = $this->deliveredDaysAgo(5, RefundRequestStatus::Pending);
        $strangers = $this->deliveredDaysAgo(5, RefundRequestStatus::Approved, customer: $this->makeStrangersOrder()->customer);

        Livewire::test(CustomerDetail::class, ['id' => $this->customer->id])
            ->assertViewHas('returnStreak', 2)
            ->assertSeeInOrder([
                'Returns in a row', 'data-customer-returns',
                now()->format('d/m/Y'), 'Smoke Kitchen', $open->order_number, 'Family pack', 'Size or fit issue', 'Awaiting decision',
                'Rival Kitchen', 'Approved',
            ], false)
            ->assertDontSee($strangers->order_number);
    }

    public function test_the_returns_are_paginated_apart_from_the_orders(): void
    {
        $this->returnsInARow(12);

        Livewire::test(CustomerDetail::class, ['id' => $this->customer->id])
            ->assertViewHas('returns', fn ($returns): bool => $returns->count() === 10 && $returns->total() === 12)
            ->call('gotoPage', 2, 'returnsPage')
            ->assertViewHas('returns', fn ($returns): bool => $returns->count() === 2)
            ->assertViewHas('rows', fn ($rows): bool => $rows->currentPage() === 1);
    }

    public function test_the_never_ordered_filter_separates_lapsed_sign_ups(): void
    {
        $lapsed = User::query()->create([
            'name' => 'Never Ordered',
            'email' => 'smoke-admin-customer-lapsed@zooneone.test',
            'password' => 'password',
            'role' => UserRole::Customer,
            'is_active' => true,
        ]);

        $this->makePlacedOrder([[$this->item, 1]]);

        Livewire::test(CustomerList::class)
            ->set('filters', ['has_ordered' => 'no'])
            ->assertSee($lapsed->email)
            ->assertDontSee($this->customer->email)
            ->set('filters', ['has_ordered' => 'yes'])
            ->assertSee($this->customer->email)
            ->assertDontSee($lapsed->email);
    }

    public function test_the_history_exports_one_customers_orders(): void
    {
        $order = $this->makePlacedOrder([[$this->item, 1]]);

        $csv = $this->csvFrom(
            Livewire::test(CustomerDetail::class, ['id' => $this->customer->id])
                ->call('export', 'csv'),
        );

        $this->assertStringContainsString($order->order_number, $csv);
        $this->assertStringContainsString('Smoke Kitchen', $csv);
    }
}
