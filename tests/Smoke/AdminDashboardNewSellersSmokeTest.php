<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Seller\Data\SellerRegistrationData;
use App\Actions\Seller\DecideSellerAccountAction;
use App\Actions\Seller\RegisterSellerAction;
use App\Enums\SellerDocumentType;
use App\Enums\SellerStatus;
use App\Enums\UserRole;
use App\Models\Seller;
use App\Models\SellerAccount;
use App\Models\User;
use App\Repositories\Contracts\DashboardRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Admin\Dashboard\Livewire\Dashboard;
use Modules\Admin\Vendor\Livewire\VendorList;
use Tests\TestCase;

/**
 * The dashboard's "Newly registered vendors" card: seller accounts waiting for
 * approval, gone once decided.
 *
 * php artisan test --testsuite=Smoke --filter=AdminDashboardNewSellersSmokeTest
 */
final class AdminDashboardNewSellersSmokeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private int $registered = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::query()->create([
            'name' => 'Dash Admin', 'email' => 'dash-admin@zooneone.test', 'password' => 'password',
            'role' => UserRole::Admin, 'is_active' => true,
        ]);
        $this->actingAs($this->admin);
    }

    public function test_a_newly_registered_vendor_without_a_store_is_listed_and_opens_the_review(): void
    {
        $this->travelTo('2026-12-16 10:00:00+00:00');
        $account = $this->registerVendor('Asha Patil');
        $this->assertSame(0, Seller::query()->count());

        $review = route('admin.vendor.review', ['id' => $account->id]);

        $this->get(route('admin.dashboard'))->assertOk()
            ->assertSee('Newly registered vendors')
            ->assertSeeInOrder(['Asha Patil', $account->owner->phone, $account->owner->email, '16/12/2026 03:30 PM'])
            ->assertSee($review, false)
            ->assertSee(e(route('admin.vendor.index', ['f' => ['status' => 'pending']])), false);

        $this->get($review)->assertOk()->assertSee('Asha Patil');
    }

    public function test_an_approved_vendor_leaves_the_card(): void
    {
        $account = $this->registerVendor('Asha Patil');
        $this->registerVendor('Ravi Kale');

        $this->approve($account);

        Livewire::test(Dashboard::class)->assertDontSee('Asha Patil')->assertSee('Ravi Kale');
    }

    public function test_rejected_suspended_and_inactive_vendors_are_not_listed_until_pending_again(): void
    {
        $decide = app(DecideSellerAccountAction::class);
        $rejected = $decide->reject($this->registerVendor('Rejected Vendor'), 'Papers are not readable.', $this->admin);
        $decide->suspend($this->approve($this->registerVendor('Suspended Vendor')), 'Repeated complaints.', $this->admin);
        $this->registerVendor('Inactive Vendor')->forceFill(['status' => SellerStatus::Inactive->value])->save();

        Livewire::test(Dashboard::class)
            ->assertDontSee('Rejected Vendor')->assertDontSee('Suspended Vendor')->assertDontSee('Inactive Vendor')
            ->assertSee('No new vendors are waiting for approval.');

        $decide->reactivate($rejected, 'Fresh papers were sent.', $this->admin);

        Livewire::test(Dashboard::class)->assertSee('Rejected Vendor');
    }

    public function test_the_card_shows_the_five_newest_first(): void
    {
        foreach (range(1, 6) as $n) {
            $this->travel(1)->minutes();
            $this->registerVendor("Vendor No{$n}");
        }

        Livewire::test(Dashboard::class)
            ->assertSeeInOrder(['Vendor No6', 'Vendor No5', 'Vendor No4', 'Vendor No3', 'Vendor No2'])
            ->assertDontSee('Vendor No1');
    }

    public function test_the_pending_count_agrees_with_pending_approvals(): void
    {
        $this->approve($this->registerVendor('Asha Patil'));
        $this->registerVendor('Ravi Kale');
        $this->registerVendor('Meera Joshi');

        $stats = app(DashboardRepositoryContract::class)->vendorStats();

        $this->assertSame(3, $stats['vendors']);
        $this->assertSame(1, $stats['activeVendors']);
        $this->assertSame(2, $stats['pendingVendors']);
        $this->assertSame($stats['pendingVendors'], app(SellerRepositoryContract::class)->pendingKycCount());

        Livewire::test(VendorList::class)->set('filters.status', SellerStatus::Pending->value)
            ->assertSee('Ravi Kale')->assertSee('Meera Joshi')->assertDontSee('Asha Patil');
    }

    private function registerVendor(string $name): SellerAccount
    {
        $n = ++$this->registered;

        return app(RegisterSellerAction::class)->handle(new SellerRegistrationData(
            ownerName: $name, email: "new-vendor-{$n}@zooneone.test", phone: (string) (9876500000 + $n), password: 'opensesame',
        ));
    }

    private function approve(SellerAccount $account): SellerAccount
    {
        foreach (SellerDocumentType::required() as $type) {
            $account->documents()->create([
                'type' => $type->value, 'original_name' => $type->value.'.pdf', 'path' => 'kyc/'.$type->value.'.pdf',
                'mime' => 'application/pdf', 'size_bytes' => 10,
            ])->forceFill(['verified_at' => now()])->save();
        }

        return app(DecideSellerAccountAction::class)->approve($account, $this->admin);
    }
}
