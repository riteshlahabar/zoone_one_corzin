<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Catalog\DeleteSuperCategoryAction;
use App\Actions\Seller\ApproveSellerAction;
use App\Actions\Seller\SuspendSellerAction;
use App\Enums\DeliveryType;
use App\Enums\DisplayMode;
use App\Enums\SellerDocumentType;
use App\Enums\SellerStatus;
use App\Enums\UserRole;
use App\Exceptions\DeleteBlockedException;
use App\Exceptions\KycIncompleteException;
use App\Exceptions\StatusTransitionDeniedException;
use App\Models\Category;
use App\Models\CommissionSlab;
use App\Models\Seller;
use App\Models\SuperCategory;
use App\Models\User;
use App\Support\IstDate;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Admin\Seller\Livewire\SellerReview;
use Modules\Admin\SuperCategory\Livewire\SuperCategoryForm;
use Tests\Smoke\Concerns\VerifiesKyc;
use Tests\TestCase;

/**
 * The smoke harness. One command proves the stack still boots: migrations run,
 * every admin route resolves, each screen returns 200 for an admin, a guest is
 * sent to /admin/login, and a non-admin is refused.
 *
 *   php artisan test --testsuite=Smoke
 */
final class AdminPanelSmokeTest extends TestCase
{
    use RefreshDatabase;
    use VerifiesKyc;

    private User $admin;

    private SuperCategory $vertical;

    private Seller $seller;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::query()->create([
            'name' => 'Smoke Admin',
            'email' => 'smoke-admin@zooneone.test',
            'password' => 'password',
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $slab = CommissionSlab::query()->create([
            'name' => 'Smoke default',
            'rate_bps' => 1000,
            'effective_from' => IstDate::today(),
            'is_active' => true,
        ]);

        $this->vertical = SuperCategory::query()->create([
            'name' => 'Food',
            'slug' => 'food',
            'icon' => 'home',
            'sort_order' => 1,
            'is_active' => true,
            'display_mode' => DisplayMode::SellerFirst->value,
            'delivery_type' => DeliveryType::Both->value,
            'min_order_paise' => 9900,
            'handler_key' => 'generic',
            'default_commission_slab_id' => $slab->id,
        ]);

        Category::query()->create([
            'super_category_id' => $this->vertical->id,
            'name' => 'Biryani',
            'slug' => 'biryani',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $owner = User::query()->create([
            'name' => 'Smoke Seller',
            'email' => 'smoke-seller@zooneone.test',
            'password' => 'password',
            'role' => UserRole::Customer,
            'is_active' => true,
        ]);

        $this->seller = Seller::query()->create([
            'user_id' => $owner->id,
            'super_category_id' => $this->vertical->id,
            'store_name' => 'Smoke Kitchen',
            'slug' => 'smoke-kitchen',
            'phone' => '9900110022',
            'address_line' => '1 Test Road',
            'city' => 'Pune',
            'state' => 'Maharashtra',
            'pincode' => '411001',
            'lat' => '18.5204303',
            'lng' => '73.8567437',
            'zone_radius_km' => '5.00',
            'delivery_type' => DeliveryType::Seller->value,
        ]);
    }

    /** Every admin screen answers 200 for a signed-in admin. */
    public function test_every_admin_screen_loads(): void
    {
        $this->actingAs($this->admin);

        $routes = [
            route('admin.dashboard'),
            route('admin.super-category.index'),
            route('admin.super-category.create'),
            route('admin.super-category.edit', ['id' => $this->vertical->id]),
            route('admin.category.index'),
            route('admin.category.create'),
            route('admin.category.edit', ['id' => Category::query()->firstOrFail()->id]),
            route('admin.seller.index'),
            route('admin.seller.review', ['id' => $this->seller->id]),
            route('admin.seller.zone', ['id' => $this->seller->id]),
            route('admin.seller.commission', ['id' => $this->seller->id]),
            route('admin.item.index'),
            route('admin.order.index'),
            route('admin.commission.index'),
            route('admin.commission.create'),
            route('admin.commission.edit', ['id' => CommissionSlab::query()->firstOrFail()->id]),
            route('admin.payout.index'),
            route('admin.payout.run'),
            route('admin.customer.index'),
            route('admin.report.sales'),
            route('admin.setting.index'),
        ];

        foreach ($routes as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_guest_is_sent_to_the_admin_login_url(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
        $this->get('/admin/login')->assertOk();
    }

    public function test_a_non_admin_account_is_refused(): void
    {
        $customer = User::query()->create([
            'name' => 'Smoke Customer',
            'email' => 'smoke-customer@zooneone.test',
            'password' => 'password',
            'role' => UserRole::Customer,
            'is_active' => true,
        ]);

        $this->actingAs($customer)->get(route('admin.dashboard'))->assertForbidden();
    }

    /** A document id belonging to another seller must not be reachable. */
    public function test_seller_documents_are_scoped_to_their_seller(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.seller.document', ['seller' => $this->seller->id, 'document' => 999]))
            ->assertNotFound();
    }

    public function test_money_is_held_and_formatted_as_paise(): void
    {
        $this->assertSame(14950, Money::fromRupees('149.50')->toPaise());
        $this->assertSame(1234567, Money::fromRupees(12345.67)->toPaise());
        $this->assertSame("\u{20B9}12,345.67", Money::fromPaise(1234567)->format());
        $this->assertSame(9900, $this->vertical->minOrder()->toPaise());
    }

    public function test_dates_display_as_dd_mm_yyyy_in_ist(): void
    {
        // 18:45 UTC on 02-12-2026 is 00:15 on 03-12-2026 in IST.
        $utc = new \DateTimeImmutable('2026-12-02 18:45:00', new \DateTimeZone('UTC'));

        $this->assertSame('03-12-2026', IstDate::date($utc));
        $this->assertSame('03-12-2026 00:15', IstDate::dateTime($utc));
        $this->assertSame('Asia/Kolkata', config('app.timezone'));
    }

    public function test_a_vertical_in_use_cannot_be_deleted(): void
    {
        $this->expectException(DeleteBlockedException::class);

        app(DeleteSuperCategoryAction::class)->handle($this->vertical);
    }

    public function test_approving_a_seller_lets_it_trade_and_promotes_its_owner(): void
    {
        $this->giveVerifiedKyc($this->seller);

        $approved = app(ApproveSellerAction::class)
            ->handle($this->seller, $this->admin);

        $this->assertSame(SellerStatus::Approved, $approved->status);
        $this->assertTrue($approved->status->canTrade());
        $this->assertSame(UserRole::Seller, $approved->owner->refresh()->role);
        $this->assertSame($this->admin->id, $approved->status_changed_by);
    }

    /**
     * The test above proves the Action. It says nothing about the button an
     * admin actually presses, and that is the half that was reported broken
     * on production — a store left Pending after the review screen said it
     * was approved. This drives the screen itself.
     */
    public function test_the_review_screen_button_approves_the_seller(): void
    {
        $this->actingAs($this->admin);
        $this->giveVerifiedKyc($this->seller);

        // Reloads over wire:navigate, so the "Sellers" badge is redrawn.
        Livewire::test(SellerReview::class, ['id' => $this->seller->id])
            ->call('approve')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.seller.review', ['id' => $this->seller->id]));

        $this->seller->refresh();

        $this->assertSame(SellerStatus::Approved, $this->seller->status);
        $this->assertSame(UserRole::Seller, $this->seller->owner->refresh()->role);
    }

    /** KYC is compulsory: no documents at all, no approval. */
    public function test_a_seller_without_kyc_cannot_be_approved(): void
    {
        try {
            app(ApproveSellerAction::class)->handle($this->seller, $this->admin);
            $this->fail('Approval without KYC should have been refused.');
        } catch (KycIncompleteException $e) {
            $this->assertStringContainsString('PAN card (not uploaded)', $e->getMessage());
        }

        $this->assertSame(SellerStatus::Pending, $this->seller->refresh()->status);
    }

    /** Uploaded is not enough — every required paper must be verified by an admin. */
    public function test_unverified_kyc_still_blocks_approval(): void
    {
        $this->giveVerifiedKyc($this->seller);
        $this->seller->documents()->where('type', SellerDocumentType::BankProof->value)
            ->first()->forceFill(['verified_at' => null])->save();

        $this->actingAs($this->admin);

        Livewire::test(SellerReview::class, ['id' => $this->seller->id])
            ->assertSee('approval is blocked')
            ->assertSee('Bank proof — uploaded, verify it below')
            ->call('approve');

        $this->assertSame(SellerStatus::Pending, $this->seller->refresh()->status);
    }

    public function test_an_illegal_status_change_is_denied(): void
    {
        $this->expectException(StatusTransitionDeniedException::class);

        // Pending may go to Approved or Rejected, never straight to Suspended.
        app(SuspendSellerAction::class)
            ->handle($this->seller, 'Not allowed from pending.', $this->admin);
    }

    /**
     * No admin form overrides submit(), so they all run the kit's catch block.
     * That block once read an empty error bag and focused nothing — see
     * docs/status/phase-1-crud-kit.md. This pins the plainest admin case.
     */
    public function test_a_blank_required_field_focuses_the_first_one_on_screen(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(SuperCategoryForm::class)
            ->set('form.name', '')
            ->set('form.icon', '')
            ->call('submit')
            ->assertHasErrors(['form.name' => 'required'])
            ->assertDispatched('crud-focus-invalid', field: 'name');
    }
}
