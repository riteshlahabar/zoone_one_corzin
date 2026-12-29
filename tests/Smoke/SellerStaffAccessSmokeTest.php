<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Order\MarkOrderPlacedAction;
use App\Actions\SellerStaff\SetStaffActiveAction;
use App\Enums\BusinessType;
use App\Enums\OrderStatus;
use App\Enums\SellerStatus;
use App\Enums\StaffPermission;
use App\Enums\UserRole;
use App\Repositories\SellerStaffRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Livewire\Mechanisms\HandleRequests\HandleRequests;
use Modules\Seller\Access\RouteAreas;
use Modules\Seller\Auth\Livewire\EmailCodeSignIn;
use Modules\Seller\Order\Livewire\OrderDetail;
use Modules\Seller\Store\Livewire\StoreList;
use Modules\Seller\Store\Livewire\StoreShutter;
use Tests\Smoke\Concerns\BuildsASellerCatalog;
use Tests\Smoke\Concerns\BuildsSellerStaff;
use Tests\TestCase;

/**
 * What a staff user of a seller may open and press: only the ticked areas, only
 * the ticked shops, and nothing once switched off.
 *
 *   php artisan test --filter=SellerStaffAccessSmokeTest
 */
final class SellerStaffAccessSmokeTest extends TestCase
{
    use BuildsASellerCatalog, BuildsSellerStaff, RefreshDatabase;

    /** One plain page per area. */
    private const PAGES = [
        'orders' => 'seller.order.incoming',
        'bookings' => 'seller.booking.index',
        'tables' => 'seller.table-booking.index',
        'lodging' => 'seller.lodging.index',
        'products' => 'seller.item.index',
        'stock' => 'seller.item.stock',
        'settings' => 'seller.store.profile',
        'reviews' => 'seller.review.index',
        'coupons' => 'seller.coupon.index',
        'earnings' => 'seller.payout.index',
    ];

    private const OWNER_PAGES = [
        'seller.staff.index', 'seller.staff.create', 'seller.kyc', 'seller.status', 'seller.stores.create',
        'seller.subscription.index', 'seller.wallet.index', 'seller.wallet.withdraw', 'seller.support',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildOrderFixture('smoke-staff');
        // A restaurant, so the Table bookings area has a page to open too.
        $this->marketplaceCategory->forceFill(['business_type' => BusinessType::Food->value])->save();
    }

    public function test_every_seller_route_has_an_area(): void
    {
        $undeclared = [];

        foreach (Route::getRoutes() as $route) {
            $name = (string) $route->getName();

            if (str_starts_with($name, 'seller.') && RouteAreas::of($name) === null) {
                $undeclared[] = $name;
            }
        }

        $this->assertSame([], $undeclared, 'Declare these in RouteAreas. Until then only the owner can open them.');
    }

    public function test_an_undeclared_route_is_the_owners_alone(): void
    {
        Route::middleware(['web', 'seller.role', 'seller.area'])->get('/seller-test-undeclared', fn (): string => 'open')->name('seller.undeclared');

        $this->actingAs($this->makeStaff(StaffPermission::cases())->user)->get('/seller-test-undeclared')->assertForbidden();
        $this->actingAs($this->owner)->get('/seller-test-undeclared')->assertOk();
    }

    public function test_each_permission_opens_its_own_area_only(): void
    {
        $this->assertSame(StaffPermission::values(), array_keys(self::PAGES), 'A new permission needs a page here.');

        foreach (StaffPermission::cases() as $permission) {
            $user = $this->makeStaff([$permission])->user;
            $this->actingAs($user)->get(route('seller.dashboard'))->assertOk();

            foreach (self::PAGES as $area => $route) {
                // The lodging pages are a lodge's alone.
                $this->marketplaceCategory->forceFill(['business_type' => ($area === 'lodging' ? BusinessType::Lodging : BusinessType::Food)->value])->save();
                $this->actingAs($user)->get(route($route))->assertStatus($area === $permission->value ? 200 : 403);
            }
        }
    }

    public function test_no_permission_opens_an_owner_screen(): void
    {
        $user = $this->makeStaff(StaffPermission::cases())->user;

        foreach (self::OWNER_PAGES as $route) {
            $this->actingAs($user)->get(route($route))->assertForbidden();
            $this->actingAs($this->owner)->get(route($route))->assertOk();
        }
    }

    public function test_another_shop_is_out_of_reach(): void
    {
        $second = $this->makeSecondStore();
        $order = $this->makeOrder([[$this->makePublishedItem(), 1]]);
        $order->forceFill(['seller_id' => $second->id])->save();
        $user = $this->makeStaff([StaffPermission::Orders])->user;

        $this->actingAs($user)->withSession(['seller.store_id' => $second->id]);
        $this->get(route('seller.dashboard'))->assertOk()->assertSee('Store: '.$this->store->store_name);
        $this->get(route('seller.order.show', $order->id))->assertNotFound();

        Livewire::test(StoreList::class)->assertDontSee($second->store_name)->call('selectStore', $second->id)->assertNotFound();
    }

    public function test_the_order_keeps_the_staff_user_who_accepted_it(): void
    {
        $order = $this->makeOrder([[$this->makePublishedItem(), 1]]);
        app(MarkOrderPlacedAction::class)->handle($order);
        $user = $this->makeStaff([StaffPermission::Orders])->user;

        Livewire::actingAs($user)->test(OrderDetail::class, ['id' => $order->id])->call('move', OrderStatus::Accepted->value);

        $this->assertSame((int) $user->id, (int) $order->refresh()->status_changed_by);
    }

    public function test_a_button_is_refused_without_the_permission(): void
    {
        $snapshot = $this->snapshotFrom($this->actingAs($this->owner)->get(route('seller.item.index')));

        $this->actingAs($this->makeStaff([StaffPermission::Orders])->user);
        $this->press($snapshot, 'export', ['csv'])->assertForbidden();
    }

    public function test_the_shutter_checks_its_own_permission(): void
    {
        Livewire::actingAs($this->makeStaff([StaffPermission::Orders])->user)->test(StoreShutter::class)->assertForbidden();
        Livewire::actingAs($this->makeStaff([StaffPermission::Settings])->user)->test(StoreShutter::class)->assertOk();
    }

    public function test_a_user_switched_off_is_out_at_the_next_request(): void
    {
        $staff = $this->makeStaff([StaffPermission::Orders]);
        $this->actingAs($staff->user)->get(route('seller.dashboard'))->assertOk();

        app(SetStaffActiveAction::class)->handle($staff, $this->store->account, false, $this->owner);

        $this->actingAs($staff->user->fresh())->get(route('seller.dashboard'))->assertRedirect(route('seller.login'));
        Livewire::test(EmailCodeSignIn::class)->set('email', $staff->user->email)->call('sendCode')
            ->assertHasErrors('email')->assertSee('This account is switched off. Please contact support.');
        $this->assertDatabaseMissing('email_otps', ['email' => $staff->user->email]);
    }

    public function test_staff_are_out_with_their_owner(): void
    {
        $staff = $this->makeStaff([StaffPermission::Orders]);
        $this->store->account->forceFill(['status' => SellerStatus::Suspended->value])->save();

        $this->actingAs($staff->user)->get(route('seller.dashboard'))->assertRedirect(route('seller.no-access'));
        $this->get(route('seller.no-access'))->assertOk()->assertDontSee('KYC');

        $this->owner->update(['is_active' => false]);
        $this->actingAs($staff->user)->get(route('seller.no-access'))->assertRedirect(route('seller.login'));
    }

    public function test_staff_are_neither_admin_nor_customer_nor_an_active_owner(): void
    {
        $user = $this->makeStaff(StaffPermission::cases())->user;
        $this->assertSame(UserRole::SellerStaff, $user->role);
        $this->store->forceFill(['last_active_at' => now()->subDays(9)])->save();

        $this->actingAs($user)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($user)->get(route('seller.register'))->assertRedirect(route('seller.dashboard'));
        $this->actingAs($user)->get(route('seller.dashboard'))->assertOk();
        $this->assertTrue($this->store->refresh()->last_active_at->isBefore(now()->subDays(8)), 'Only the owner restarts the inactivity timer.');
        $this->actingAs($user)->get(route('customer.checkout'))->assertRedirect(route('customer.login'));
    }

    /** Columns a customer, an admin or the owner writes, never a staff user; and sign-in codes, which go with the user. */
    public function test_every_link_to_a_user_is_known_to_the_delete_guard(): void
    {
        $never = [
            'coupons.blocked_by', 'item_change_requests.reviewed_by', 'payouts.paid_by', 'phone_otps.user_id', 'refund_requests.decided_by', 'reviews.moderated_by',
            'seller_accounts.status_changed_by', 'seller_accounts.user_id', 'seller_bank_accounts.verified_by', 'seller_staff.user_id',
            'seller_subscriptions.decided_by', 'sellers.status_changed_by', 'sellers.user_id', 'support_ticket_messages.user_id',
            'support_tickets.user_id', 'withdrawal_requests.decided_by', 'withdrawal_requests.requested_by',
        ];

        foreach (Schema::getTableListing(schemaQualified: false) as $table) {
            foreach (Schema::getForeignKeys($table) as $key) {
                $column = $key['columns'][0];

                if ($key['foreign_table'] !== 'users' || $column === 'customer_id' || in_array("{$table}.{$column}", $never, true)) {
                    continue;
                }

                $this->assertSame($column, SellerStaffRepository::HISTORY[$table] ?? null, "Decide whether {$table}.{$column} can name a staff user.");
            }
        }
    }

    private function snapshotFrom(TestResponse $page): string
    {
        $page->assertOk();
        $this->assertSame(1, preg_match('/wire:snapshot="([^"]+)"/', (string) $page->getContent(), $match));

        return html_entity_decode($match[1], ENT_QUOTES);
    }

    /** @param  list<mixed>  $params */
    private function press(string $snapshot, string $method, array $params): TestResponse
    {
        return $this->withHeaders(['X-Livewire' => '1'])->postJson(app(HandleRequests::class)->getUpdateUri(), [
            '_token' => csrf_token(),
            'components' => [['snapshot' => $snapshot, 'updates' => (object) [], 'calls' => [['path' => '', 'method' => $method, 'params' => $params]]]],
        ]);
    }
}
