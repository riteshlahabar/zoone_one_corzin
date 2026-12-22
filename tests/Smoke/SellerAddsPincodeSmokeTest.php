<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Pincode\AddSellerPincodeAction;
use App\Enums\SellerStatus;
use App\Models\PincodeCentroid;
use App\Models\Seller;
use App\Repositories\Contracts\PincodeRepositoryContract;
use App\Support\CustomerLocation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Admin\Pincode\Livewire\PincodeList;
use Modules\Customer\Shell\Livewire\LocationPicker;
use Modules\Seller\Store\Livewire\SalesCoverage;
use Modules\Seller\Store\Livewire\StoreCreateForm;
use Modules\Seller\Store\Livewire\StoreProfileForm;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\TestCase;

/**
 * Owner, 16-12-2026: a pincode a seller enters is never refused for not being
 * in our list. It joins the list, the admin sees it, and customers find the
 * store by it. 560099 (Bengaluru) is in no list here.
 *
 *   php artisan test --filter=SellerAddsPincodeSmokeTest
 */
final class SellerAddsPincodeSmokeTest extends TestCase
{
    use BuildsACustomerBasket, RefreshDatabase;

    private const NEW = '560099';

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('adds-pincode');
        PincodeCentroid::query()->create(['pincode' => '411001', 'lat' => 18.5204, 'lng' => 73.8567, 'city' => 'Pune', 'state' => 'Maharashtra']);
    }

    public function test_adding_a_store_adds_its_new_pincode_for_the_admin_at_once(): void
    {
        $this->addStore()->assertHasNoErrors()->assertDontSee('not in our list');

        $row = PincodeCentroid::query()->findOrFail(self::NEW);
        $this->assertSame(['Bengaluru', 'Karnataka', null, null], [$row->city, $row->state, $row->lat, $row->lng]);

        $store = $this->addedStore();
        $this->assertSame([self::NEW, null, null], [$store->pincode, $store->lat, $store->lng]);

        Livewire::actingAs($this->marketplaceAdmin)->test(PincodeList::class)
            ->set('filters.map_location', 'no')
            ->assertSee(self::NEW)->assertSee('Bengaluru')->assertSee('No map location yet')->assertDontSee('411001')
            ->assertDontSee('Add pincode');
        $this->assertSame(1, (int) app(PincodeRepositoryContract::class)
            ->listQuery()->find(self::NEW)->sellers_count);
    }

    public function test_editing_a_store_adds_the_pincode_and_drops_the_old_places_location(): void
    {
        $this->store->update(['pincode' => '411001', 'lat' => '18.5204', 'lng' => '73.8567']);
        $this->editProfile(self::NEW, 'Bengaluru', 'Karnataka')->assertHasNoErrors();

        $this->assertNotNull(PincodeCentroid::query()->find(self::NEW));
        $this->assertFalse($this->store->refresh()->hasLocation(), 'Pune is not where a Bengaluru shop is.');

        $this->editProfile('411001', 'Pune', 'Maharashtra')->assertHasNoErrors();
        $this->assertSame('18.5204000', $this->store->refresh()->lat);
    }

    public function test_a_pin_the_seller_set_itself_survives_a_pincode_change(): void
    {
        $this->store->update(['pincode' => '411001', 'lat' => '18.5311', 'lng' => '73.8444']);
        $this->editProfile(self::NEW, 'Bengaluru', 'Karnataka')->assertHasNoErrors();

        $this->assertSame('18.5311000', $this->store->refresh()->lat);
    }

    public function test_two_sellers_with_the_same_new_pincode_share_one_row(): void
    {
        $this->addStore()->assertHasNoErrors();
        $this->addStore(['city' => 'Somewhere', 'state' => 'Kerala', 'store_name' => 'Second Shop'])->assertHasNoErrors();

        $row = PincodeCentroid::query()->findOrFail(self::NEW);
        $this->assertSame(['Bengaluru', 'Karnataka'], [$row->city, $row->state], 'The first entry stays.');
        $this->assertSame(2, Seller::query()->where('pincode', self::NEW)->count());
    }

    /** The other seller's row lands between our look and our insert. */
    public function test_losing_the_race_to_another_seller_is_not_an_error(): void
    {
        $raced = false;
        DB::listen(function ($query) use (&$raced): void {
            if (! $raced && str_starts_with($query->sql, 'select') && in_array(self::NEW, $query->bindings, true)) {
                $raced = true;
                PincodeCentroid::query()->create(['pincode' => self::NEW, 'city' => 'Anekal', 'state' => 'Karnataka']);
            }
        });

        $row = app(AddSellerPincodeAction::class)->handle(self::NEW, 'Bengaluru', 'Karnataka');

        $this->assertTrue($raced);
        $this->assertSame('Anekal', $row->city);
    }

    public function test_an_official_row_is_never_changed_and_still_checks_the_state(): void
    {
        $this->addStore(['pincode' => '411001', 'city' => 'Poona', 'state' => 'Maharashtra'])->assertHasNoErrors();
        $this->assertSame('Pune', PincodeCentroid::query()->findOrFail('411001')->city);

        $this->addStore(['pincode' => '411001', 'city' => 'Panaji', 'state' => 'Goa', 'store_name' => 'Goa Shop'])
            ->assertHasErrors('form.pincode')->assertSee('Pincode 411001 is in Maharashtra.');
    }

    public function test_wrong_formats_are_refused_on_the_field(): void
    {
        foreach (['012345', '56009', '5600991', '56OO99'] as $bad) {
            $this->addStore(['pincode' => $bad])->assertHasErrors(['form.pincode' => 'regex'])
                ->assertSee('Enter a valid 6-digit Indian pincode');
        }
        $this->editProfile('99', 'Pune', 'Maharashtra')->assertHasErrors(['form.pincode' => 'regex']);

        $this->assertSame(1, PincodeCentroid::query()->count());
    }

    public function test_sales_coverage_asks_the_city_and_state_of_a_new_pincode(): void
    {
        $screen = Livewire::actingAs($this->owner)->test(SalesCoverage::class)
            ->set('pincodeTerm', self::NEW)->assertSee('is new to ZooneOne')
            ->call('addNewPincode')->assertHasErrors(['newCity' => 'required', 'newState' => 'required'])
            ->assertDispatched('crud-focus-invalid', field: 'newCity')
            ->set('newCity', 'BENGALURU')->set('newState', 'Karnataka')->call('addNewPincode')
            ->assertHasNoErrors()->assertSet('newPlaces', [self::NEW => ['city' => 'BENGALURU', 'state' => 'Karnataka']]);
        $this->assertNull(PincodeCentroid::query()->find(self::NEW), 'Nothing is written before Save.');

        $screen->call('save')->assertHasNoErrors();

        $this->assertSame('Bengaluru', PincodeCentroid::query()->findOrFail(self::NEW)->city);
        $this->get(route('customer.search', ['q' => self::NEW]))->assertSeeText('Smoke Kitchen');
    }

    public function test_a_customer_finds_the_store_and_its_items_by_the_pincode_once_published(): void
    {
        $this->makePublishedItem('Ragi Cookies');
        $this->store->forceFill(['pincode' => self::NEW, 'is_published' => false])->save();
        app(AddSellerPincodeAction::class)->handle(self::NEW, 'Bengaluru', 'Karnataka');
        $none = 'No seller is available for pincode '.self::NEW.' yet.';

        $this->get(route('customer.search', ['q' => self::NEW]))->assertOk()
            ->assertSeeText($none)->assertDontSeeText('Smoke Kitchen')->assertDontSeeText('Ragi Cookies');

        $this->store->forceFill(['is_published' => true])->save();

        foreach ([self::NEW, '560 099'] as $typed) {
            $this->get(route('customer.search', ['q' => $typed]))->assertOk()
                ->assertSeeText('Smoke Kitchen')->assertSeeText('Ragi Cookies')->assertDontSeeText($none);
        }
        $this->get(route('customer.search', ['q' => self::NEW, 'in' => 'service']))->assertOk()
            ->assertSeeText('have nothing in Services yet')->assertDontSeeText($none);

        Livewire::test(LocationPicker::class)->set('pincode', self::NEW)->call('apply')->assertHasNoErrors();
        $this->get(route('customer.stores'))->assertOk()->assertSeeText('Smoke Kitchen')->assertDontSeeText($none);
    }

    public function test_a_pincode_nobody_knows_gets_the_no_seller_message_in_both_places(): void
    {
        $none = 'No seller is available for pincode 799001 yet.';

        $this->get(route('customer.search', ['q' => '799001']))->assertOk()->assertSeeText($none);
        Livewire::test(LocationPicker::class)->set('pincode', '799001')->call('apply')->assertHasNoErrors();
        $this->assertSame('799001', session(CustomerLocation::SESSION_KEY));
        $this->get(route('customer.home'))->assertOk()->assertSeeText($none)->assertDontSeeText('not in our list');
    }

    /* ------------------------------------------------------------ helpers */

    /** @param array<string, string> $overrides */
    private function addStore(array $overrides = []): Testable
    {
        $screen = Livewire::actingAs($this->owner)->test(StoreCreateForm::class)
            ->set('form.business_type', $this->vertical->value)
            ->set('form.category_id', (string) $this->marketplaceCategory->id);

        $form = [
            'store_name' => 'Electronic City Shop', 'phone' => '9876543210', 'address_line' => '12 Hosur Road',
            'address_line_2' => 'Electronic City', 'city' => 'Bengaluru', 'district' => 'Bengaluru Urban', 'state' => 'Karnataka', 'pincode' => self::NEW, ...$overrides,
        ];

        foreach ($form as $field => $value) {
            $screen->set("form.{$field}", $value);
        }

        return $screen->call('submit');
    }

    private function addedStore(): Seller
    {
        $store = Seller::query()->where('store_name', 'Electronic City Shop')->sole();
        $this->assertSame(SellerStatus::Approved, $store->status);

        return $store;
    }

    private function editProfile(string $pincode, string $city, string $state): Testable
    {
        return Livewire::actingAs($this->owner)->test(StoreProfileForm::class)
            ->set('form.pincode', $pincode)->set('form.city', $city)->set('form.state', $state)->call('submit');
    }
}
