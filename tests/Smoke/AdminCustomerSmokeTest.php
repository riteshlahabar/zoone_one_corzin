<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Customer\SetCustomerAccessAction;
use App\Enums\UserRole;
use App\Models\Item;
use App\Models\User;
use App\Repositories\Contracts\CustomerRepositoryContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Admin\Customer\Livewire\CustomerDetail;
use Modules\Admin\Customer\Livewire\CustomerList;
use RuntimeException;
use Tests\Smoke\Concerns\DrivesCustomerOrders;
use Tests\Smoke\Concerns\ReadsAnExport;
use Tests\TestCase;

/**
 * Menu 9 — customer accounts, their order history, and blocking.
 *
 * What is worth a test each:
 *
 *   1. Only customer accounts are listed or reachable — a seller's id is a 404.
 *   2. Blocking writes the one flag every customer door already reads.
 *   3. The history a customer sees and the one admin sees are the same rows.
 *   4. Delivered spend counts delivered orders and nothing else.
 *
 *   php artisan test --testsuite=Smoke
 */
final class AdminCustomerSmokeTest extends TestCase
{
    use DrivesCustomerOrders;
    use ReadsAnExport;
    use RefreshDatabase;

    private Item $item;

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
     * The scoping that matters: this screen can block an account, so a seller's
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

    public function test_blocking_an_account_refuses_its_password_and_its_session(): void
    {
        $this->assertTrue($this->customer->canSignIn());

        Livewire::test(CustomerDetail::class, ['id' => $this->customer->id])
            ->call('blockCustomer');

        $this->customer->refresh();
        $this->assertFalse($this->customer->canSignIn());

        // The door every customer screen already reads: a blocked account is
        // signed out on its next authenticated request.
        $this->actingAs($this->customer)
            ->get(route('customer.account'))
            ->assertRedirect(route('customer.login'));

        $this->assertGuest();
    }

    public function test_unblocking_lets_them_back_in(): void
    {
        app(SetCustomerAccessAction::class)->handle($this->customer, false);

        $this->actingAs($this->marketplaceAdmin);

        Livewire::test(CustomerDetail::class, ['id' => $this->customer->id])
            ->call('unblockCustomer');

        $this->assertTrue($this->customer->refresh()->canSignIn());

        $this->actingAs($this->customer)
            ->get(route('customer.account'))
            ->assertOk();
    }

    /** The floor under the screen: the Action refuses any other role itself. */
    public function test_the_action_refuses_a_seller_or_an_admin_account(): void
    {
        foreach ([$this->owner, $this->marketplaceAdmin] as $account) {
            try {
                app(SetCustomerAccessAction::class)->handle($account, false);
                $this->fail('A non-customer account was blocked through the customer action.');
            } catch (RuntimeException) {
                $this->assertTrue($account->refresh()->canSignIn());
            }
        }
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
