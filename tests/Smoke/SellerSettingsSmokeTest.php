<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Seller\SetSellerCommissionAction;
use App\Enums\DeliveryType;
use App\Enums\DisplayMode;
use App\Enums\UserRole;
use App\Models\CommissionSlab;
use App\Models\Seller;
use App\Models\SuperCategory;
use App\Models\User;
use App\Repositories\Contracts\SellerRepositoryContract;
use App\Support\IstDate;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Admin\Seller\Livewire\SellerCommissionForm;
use Modules\Admin\Seller\Livewire\SellerZoneForm;
use Tests\TestCase;

/**
 * The two settings an admin changes on an existing store: its service zone and
 * its commission override. Kept apart from AdminPanelSmokeTest, which proves
 * routes and guards rather than what a screen writes.
 *
 *   php artisan test --testsuite=Smoke
 */
final class SellerSettingsSmokeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Seller $seller;

    private CommissionSlab $verticalSlab;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::query()->create([
            'name' => 'Settings Admin',
            'email' => 'settings-admin@zooneone.test',
            'password' => 'password',
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $this->verticalSlab = CommissionSlab::query()->create([
            'name' => 'Settings default',
            'rate_bps' => 1000,
            'effective_from' => IstDate::today(),
            'is_active' => true,
        ]);

        $vertical = SuperCategory::query()->create([
            'name' => 'Food',
            'slug' => 'food',
            'icon' => 'home',
            'sort_order' => 1,
            'is_active' => true,
            'display_mode' => DisplayMode::SellerFirst->value,
            'delivery_type' => DeliveryType::Both->value,
            'min_order_paise' => 9900,
            'handler_key' => 'generic',
            'default_commission_slab_id' => $this->verticalSlab->id,
        ]);

        $owner = User::query()->create([
            'name' => 'Settings Seller',
            'email' => 'settings-seller@zooneone.test',
            'password' => 'password',
            'role' => UserRole::Customer,
            'is_active' => true,
        ]);

        $this->seller = Seller::query()->create([
            'user_id' => $owner->id,
            'super_category_id' => $vertical->id,
            'store_name' => 'Settings Kitchen',
            'slug' => 'settings-kitchen',
            'phone' => '9900110044',
            'address_line' => '3 Test Road',
            'city' => 'Pune',
            'state' => 'Maharashtra',
            'pincode' => '411001',
            'lat' => '18.5204303',
            'lng' => '73.8567437',
            'zone_radius_km' => '5.00',
            'delivery_type' => DeliveryType::Seller->value,
        ]);
    }

    public function test_the_zone_screen_saves_a_radius_and_a_paise_minimum(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(SellerZoneForm::class, ['id' => $this->seller->id])
            ->set('form.zone_radius_km', '8.5')
            ->set('form.closes_at', '23:30')
            ->set('form.min_order_rupees', '149.50')
            ->call('submit')
            ->assertHasNoErrors();

        $this->seller->refresh();

        $this->assertSame('8.50', (string) $this->seller->zone_radius_km);
        $this->assertSame(14950, $this->seller->min_order_paise);

        // Stored as H:i:s, so Seller::isOpenNow() compares it against a full clock.
        $this->assertSame('23:30:00', (string) $this->seller->closes_at);
    }

    public function test_a_blank_minimum_falls_back_to_the_vertical_floor(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(SellerZoneForm::class, ['id' => $this->seller->id])
            ->set('form.min_order_rupees', '')
            ->call('submit')
            ->assertHasNoErrors();

        $this->seller->refresh();

        $this->assertNull($this->seller->min_order_paise);
        $this->assertSame(9900, $this->seller->minOrder()->toPaise());
    }

    public function test_the_zone_screen_rejects_an_unusable_zone_per_field(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(SellerZoneForm::class, ['id' => $this->seller->id])
            ->set('form.lat', 'not-a-latitude')
            ->set('form.zone_radius_km', '500')
            ->call('submit')
            ->assertHasErrors([
                'form.lat' => 'numeric',
                'form.zone_radius_km' => 'max',
            ])
            // Latitude is first in on-screen order, so it is the one focused —
            // not whichever rule the validator happened to report first.
            ->assertDispatched('crud-focus-invalid', field: 'lat');

        // Nothing is written while the form is invalid.
        $this->assertSame('5.00', (string) $this->seller->refresh()->zone_radius_km);
    }

    public function test_a_commission_override_is_a_new_row_and_leaves_the_shared_slab_alone(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(SellerCommissionForm::class, ['id' => $this->seller->id])
            ->set('form.rate_percent', '12.5')
            ->set('form.flat_fee_rupees', '5.00')
            ->set('form.effective_from', IstDate::today()->format(IstDate::INPUT_DATE))
            ->call('submit')
            ->assertHasNoErrors();

        $override = CommissionSlab::query()->where('seller_id', $this->seller->id)->sole();

        $this->assertSame(1250, $override->rate_bps);
        $this->assertSame(500, $override->flat_fee_paise);
        $this->assertSame('12.50%', $override->ratePercent());

        // The vertical default is never edited into an override.
        $this->assertSame(1000, $this->verticalSlab->refresh()->rate_bps);
        $this->assertNull($this->verticalSlab->seller_id);

        // effective_from is the IST calendar day picked, not the UTC day before.
        $this->assertSame(
            IstDate::today()->format(IstDate::INPUT_DATE),
            $override->effective_from->format(IstDate::INPUT_DATE),
        );
    }

    public function test_the_commission_screen_refuses_a_backdated_override(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(SellerCommissionForm::class, ['id' => $this->seller->id])
            ->set('form.rate_percent', '12.5')
            ->set('form.effective_from', IstDate::today()->subDay()->format(IstDate::INPUT_DATE))
            ->call('submit')
            ->assertHasErrors(['form.effective_from' => 'after_or_equal']);

        $this->assertSame(0, CommissionSlab::query()->whereNotNull('seller_id')->count());
    }

    public function test_the_override_in_force_today_is_the_one_a_new_order_would_snapshot(): void
    {
        $sellers = app(SellerRepositoryContract::class);

        // With no override, the vertical default applies.
        $this->assertSame(
            $this->verticalSlab->id,
            $sellers->effectiveCommissionSlab($this->seller)?->id,
        );

        $override = app(SetSellerCommissionAction::class)->handle(
            seller: $this->seller,
            rateBps: 1500,
            flatFee: Money::zero(),
            effectiveFrom: IstDate::today(),
        );

        $this->assertSame($override->id, $sellers->effectiveCommissionSlab($this->seller)?->id);
        $this->assertCount(1, $sellers->commissionOverrides($this->seller));
    }

    public function test_a_second_override_closes_the_one_it_replaces(): void
    {
        $action = app(SetSellerCommissionAction::class);

        $first = $action->handle($this->seller, 1500, Money::zero(), IstDate::today());
        $action->handle($this->seller, 1800, Money::zero(), IstDate::today()->addDays(7));

        $this->assertNotNull($first->refresh()->effective_to);
        $this->assertCount(
            2,
            app(SellerRepositoryContract::class)->commissionOverrides($this->seller),
        );
    }
}
