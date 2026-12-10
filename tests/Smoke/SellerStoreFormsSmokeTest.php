<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\DeliveryType;
use App\Enums\SellerStatus;
use App\Enums\UserRole;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Seller\Store\Livewire\StoreProfileForm;
use Modules\Seller\Store\Livewire\StoreTimingsForm;
use Modules\Seller\Store\Livewire\StoreZoneForm;
use Tests\Smoke\Concerns\BuildsASellerStore;
use Tests\TestCase;

/**
 * The three store-settings forms: what they read back, what they write
 * through their Action, and what they refuse.
 *
 * Panel access and the shutter are covered by SellerPanelSmokeTest.
 *
 *   php artisan test --testsuite=Smoke
 */
final class SellerStoreFormsSmokeTest extends TestCase
{
    use BuildsASellerStore, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildApprovedStore('smoke-forms');
    }

    public function test_the_profile_form_saves_through_its_action(): void
    {
        Livewire::actingAs($this->owner)
            ->test(StoreProfileForm::class)
            ->assertSet('form.store_name', 'Smoke Kitchen')
            ->set('form.store_name', 'Smoke Kitchen & Grill')
            ->set('form.phone', '9876543210')
            ->set('form.gstin', '27aaaaa0000a1z5')
            ->set('form.city', 'Mumbai')
            ->call('submit')
            ->assertHasNoErrors();

        $this->store->refresh();

        $this->assertSame('Smoke Kitchen & Grill', $this->store->store_name);
        $this->assertSame('9876543210', $this->store->phone);
        // StoreProfileData uppercases a GSTIN, so lowercase input is accepted.
        $this->assertSame('27AAAAA0000A1Z5', $this->store->gstin);
        $this->assertSame('Mumbai', $this->store->city);
    }

    /** The fields a seller may not change are not on the form at all. */
    public function test_the_profile_form_cannot_change_the_slug(): void
    {
        Livewire::actingAs($this->owner)
            ->test(StoreProfileForm::class)
            ->set('form.slug', 'promoted-kitchen')
            ->call('submit')
            ->assertHasNoErrors();

        $this->assertSame('smoke-kitchen', $this->store->refresh()->slug);
    }

    public function test_the_profile_form_reports_each_bad_field_by_name(): void
    {
        Livewire::actingAs($this->owner)
            ->test(StoreProfileForm::class)
            ->set('form.store_name', '')
            ->set('form.phone', '12345')
            ->set('form.pincode', '011001')
            ->call('submit')
            ->assertHasErrors([
                'form.store_name' => 'required',
                'form.phone' => 'regex',
                'form.pincode' => 'regex',
            ])
            // The first invalid field in on-screen order, not validator order.
            ->assertDispatched('crud-focus-invalid', field: 'store_name');

        $this->assertSame('Smoke Kitchen', $this->store->refresh()->store_name);
    }

    /** Times go into the `time` column as HH:MM:SS, and money as paise. */
    public function test_the_timings_form_normalises_the_window_and_stores_paise(): void
    {
        Livewire::actingAs($this->owner)
            ->test(StoreTimingsForm::class)
            ->assertSet('form.mon_opens', '09:00')
            ->assertSet('form.min_order_rupees', '')
            ->set('form.fri_opens', '18:00')
            ->set('form.fri_closes', '02:00')
            ->set('form.min_order_rupees', '149.50')
            ->call('submit')
            ->assertHasNoErrors();

        $this->store->refresh();
        $friday = $this->store->weeklyHours->firstWhere('weekday', 5);

        // An overnight window is legitimate and is stored as typed.
        $this->assertSame('18:00:00', (string) $friday->opens_at);
        $this->assertSame('02:00:00', (string) $friday->closes_at);
        $this->assertSame(14950, $this->store->min_order_paise);
        $this->assertSame(14950, $this->store->minOrder()->toPaise());
    }

    /** Blank means "use the category floor", not zero. */
    public function test_clearing_the_minimum_order_falls_back_to_the_category_floor(): void
    {
        $this->store->forceFill(['min_order_paise' => 50000])->save();

        Livewire::actingAs($this->owner)
            ->test(StoreTimingsForm::class)
            ->set('form.min_order_rupees', '')
            ->call('submit')
            ->assertHasNoErrors();

        $this->store->refresh();

        $this->assertNull($this->store->min_order_paise);
        $this->assertSame(9900, $this->store->minOrder()->toPaise());
    }

    public function test_the_timings_form_refuses_a_zero_length_window(): void
    {
        Livewire::actingAs($this->owner)
            ->test(StoreTimingsForm::class)
            ->set('form.wed_opens', '09:00')
            ->set('form.wed_closes', '09:00')
            ->call('submit')
            ->assertHasErrors(['form.wed_closes' => 'different'])
            ->assertDispatched('crud-focus-invalid', field: 'wed_closes');
    }

    public function test_the_zone_form_saves_the_pin_radius_and_delivery_type(): void
    {
        Livewire::actingAs($this->owner)
            ->test(StoreZoneForm::class)
            ->assertSet('form.zone_radius_km', '5.00')
            ->set('form.zone_radius_km', '7.5')
            ->set('form.lat', '19.0759837')
            ->set('form.lng', '72.8776559')
            ->assertSet('form.offers_delivery', true)
            ->assertSet('form.offers_pickup', false)
            ->set('form.offers_pickup', true)
            ->call('submit')
            ->assertHasNoErrors();

        $this->store->refresh();

        $this->assertSame('7.50', (string) $this->store->zone_radius_km);
        $this->assertSame('19.0759837', (string) $this->store->lat);
        $this->assertSame(DeliveryType::Both, $this->store->delivery_type);
    }

    public function test_the_zone_form_rejects_a_radius_outside_the_operational_cap(): void
    {
        Livewire::actingAs($this->owner)
            ->test(StoreZoneForm::class)
            ->set('form.zone_radius_km', '500')
            ->call('submit')
            ->assertHasErrors(['form.zone_radius_km' => 'max']);

        $this->assertSame('5.00', (string) $this->store->refresh()->zone_radius_km);
    }

    /**
     * The IDOR case from docs/rules/security.md. No Store route carries an
     * id, so a second seller signing in edits its own row and nothing else —
     * there is no identifier to swap.
     */
    public function test_a_seller_can_only_ever_edit_its_own_store(): void
    {
        $intruder = User::query()->create([
            'name' => 'Smoke Rival',
            'email' => 'smoke-forms-rival@zooneone.test',
            'password' => 'password',
            'role' => UserRole::Seller,
            'is_active' => true,
        ]);

        $rival = Seller::query()->create([
            'user_id' => $intruder->id,
            'super_category_id' => $this->vertical->id,
            'store_name' => 'Rival Kitchen',
            'slug' => 'rival-kitchen',
            'phone' => '9900110033',
            'address_line' => '2 Test Road',
            'city' => 'Nashik',
            'state' => 'Maharashtra',
            'pincode' => '422001',
            'lat' => '19.9974533',
            'lng' => '73.7898023',
            'zone_radius_km' => '3.00',
            'delivery_type' => DeliveryType::Pickup->value,
        ]);
        $rival->forceFill(['status' => SellerStatus::Approved->value])->save();

        Livewire::actingAs($intruder)
            ->test(StoreProfileForm::class)
            // The form opened on the rival's own record, not the first store.
            ->assertSet('form.store_name', 'Rival Kitchen')
            ->set('form.store_name', 'Rival Kitchen Renamed')
            ->call('submit')
            ->assertHasNoErrors();

        $this->assertSame('Rival Kitchen Renamed', $rival->refresh()->store_name);
        $this->assertSame('Smoke Kitchen', $this->store->refresh()->store_name);
    }

    public function test_the_zone_form_rejects_coordinates_off_the_globe(): void
    {
        Livewire::actingAs($this->owner)
            ->test(StoreZoneForm::class)
            ->set('form.lat', '99.5')
            ->set('form.lng', 'not-a-number')
            ->call('submit')
            ->assertHasErrors([
                'form.lat' => 'between',
                'form.lng' => 'numeric',
            ]);
    }
}
