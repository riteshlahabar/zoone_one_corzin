<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\SellerStatus;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Seller\Account\Livewire\OwnDetailsForm;
use Modules\Seller\Store\Livewire\StoreProfileForm;
use Tests\Smoke\Concerns\BuildsASellerStore;
use Tests\TestCase;

/**
 * My store → Profile: the owner's login details, the full address and the
 * shop's location, and the directions customers get from them.
 *
 *   php artisan test --filter=SellerStoreProfileSmokeTest
 */
final class SellerStoreProfileSmokeTest extends TestCase
{
    use BuildsASellerStore, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildApprovedStore('store-profile');
    }

    public function test_the_owner_edits_its_own_login_details(): void
    {
        Livewire::actingAs($this->owner)->test(StoreProfileForm::class)
            ->assertSet('form.owner_email', $this->owner->email)
            ->set('form.owner_name', 'Renamed Owner')
            ->set('form.owner_email', ' Renamed.Owner@ZooneOne.test')
            ->set('form.owner_phone', '9812345670')
            ->set('form.role', UserRole::Admin->value)
            ->call('submit')->assertHasNoErrors();

        $owner = $this->owner->fresh();
        $this->assertSame(
            ['Renamed Owner', 'renamed.owner@zooneone.test', '9812345670', UserRole::Seller],
            [$owner->name, $owner->email, $owner->phone, $owner->role],
        );
        $this->assertSame('9900110022', $this->store->fresh()->phone, 'The shop keeps its own number.');
    }

    public function test_another_sellers_email_or_mobile_is_refused_and_nothing_is_saved(): void
    {
        User::query()->create([
            'name' => 'Someone Else', 'email' => 'taken@zooneone.test', 'phone' => '9833333333',
            'password' => 'password', 'role' => UserRole::Seller, 'is_active' => true,
        ]);

        Livewire::actingAs($this->owner)->test(StoreProfileForm::class)
            ->set('form.store_name', 'Not Saved')
            ->set('form.owner_email', 'TAKEN@zooneone.test')->set('form.owner_phone', '9833333333')
            ->call('submit')
            ->assertHasErrors(['form.owner_email' => 'unique', 'form.owner_phone' => 'unique'])
            ->assertDispatched('crud-focus-invalid', field: 'owner_email')
            ->set('form.owner_email', $this->owner->email)->set('form.owner_phone', '12345')
            ->call('submit')->assertHasErrors(['form.owner_phone' => 'regex']);

        $this->assertSame('Smoke Kitchen', $this->store->fresh()->store_name);
    }

    public function test_a_pending_seller_corrects_its_details_on_the_status_page(): void
    {
        $this->store->account->forceFill(['status' => SellerStatus::Pending->value])->save();
        $this->store->forceFill(['status' => SellerStatus::Pending->value])->save();

        $this->actingAs($this->owner->fresh())->get(route('seller.status'))->assertOk()
            ->assertSeeText(['Your details', 'Change password']);
        Livewire::actingAs($this->owner->fresh())->test(OwnDetailsForm::class)
            ->set('form.owner_name', 'Right Name')->call('submit')->assertHasNoErrors();

        $this->assertSame('Right Name', $this->owner->fresh()->name);
    }

    public function test_every_address_box_but_the_landmark_is_required(): void
    {
        // A store from before the area and the district were asked.
        $this->store->update(['address_line_2' => null, 'district' => null]);

        Livewire::actingAs($this->owner)->test(StoreProfileForm::class)
            ->call('submit')
            ->assertHasErrors(['form.address_line_2' => 'required', 'form.district' => 'required'])
            ->assertDispatched('crud-focus-invalid', field: 'address_line_2')
            ->set('form.address_line_2', 'Baner')->set('form.district', 'Pune Rural')
            ->call('submit')->assertHasNoErrors();

        $this->get(route('customer.store', ['id' => $this->store->id]))->assertOk()
            ->assertSeeText('1 Test Road, Baner, Pune, Dist. Pune Rural, Maharashtra 411001');
    }

    public function test_an_unchanged_form_leaves_the_position_alone(): void
    {
        $this->store->update(['lat' => '18.6000001', 'lng' => '73.9000001']);

        Livewire::actingAs($this->owner)->test(StoreProfileForm::class)->call('submit')->assertHasNoErrors();

        $store = $this->store->fresh();
        $this->assertSame(['18.6000001', '73.9000001'], [$store->lat, $store->lng]);
    }

    public function test_the_old_delivery_zone_address_opens_the_profile(): void
    {
        $this->actingAs($this->owner)->get('/seller/store/zone')->assertRedirect(route('seller.store.profile'));
    }

    public function test_directions_go_to_the_pin_or_else_to_the_address(): void
    {
        $label = 'aria-label="Get Directions to Smoke Kitchen';
        $pages = [route('customer.stores'), route('customer.store', ['id' => $this->store->id])];

        foreach ($pages as $page) {
            $this->get($page)->assertOk()->assertSee($label, false)->assertSee('destination=18.520430%2C73.856744', false);
        }

        $this->store->update(['lat' => null, 'lng' => null]);

        foreach ($pages as $page) {
            $this->get($page)->assertOk()->assertSee($label, false)
                ->assertSee('destination=Smoke+Kitchen%2C+1+Test+Road%2C+Shivajinagar%2C+Pune', false);
        }
    }
}
