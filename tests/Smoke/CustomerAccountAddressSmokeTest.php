<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\UserRole;
use App\Models\Address;
use App\Models\User;
use App\Repositories\Contracts\AddressRepositoryContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Customer\Account\Livewire\AccountDashboard;
use Modules\Customer\Account\Livewire\AddressBook;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\TestCase;

/**
 * Account → My Addresses and Account → Dashboard.
 *
 * Both are driven by ids and counts that arrive from the browser, so most of
 * what follows is the IDOR proof: every address operation resolves its id
 * through AddressRepository::findForCustomer() with the session's customer id,
 * and every dashboard figure comes from a repository method that already takes
 * that id. Another customer's address must be a no-op, never a row.
 *
 *   php artisan test --filter=CustomerAccountAddressSmokeTest
 */
final class CustomerAccountAddressSmokeTest extends TestCase
{
    use BuildsACustomerBasket;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('account-address');
    }

    /* --------------------------------------------------------- address book */

    public function test_the_address_book_saves_corrects_and_removes_an_address(): void
    {
        $component = Livewire::actingAs($this->customer)
            ->test(AddressBook::class)
            ->call('addAddress')
            ->set('label', 'Office')
            ->set('contactName', 'Smoke Shopper')
            ->set('contactPhone', '9900110044')
            ->set('addressLine', 'Office 604, Business Bay, Baner')
            ->set('city', 'Pune')
            ->set('pincode', '411045')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('address-saved');

        $address = Address::query()->firstOrFail();

        $this->assertSame((int) $this->customer->id, (int) $address->customer_id);
        // The first address in an empty book is the default, and the form did
        // not decide that — SaveAddressAction did.
        $this->assertTrue($address->is_default);

        $component->call('edit', $address->id)
            ->assertSet('city', 'Pune')
            ->set('addressLine', 'Office 605, Business Bay, Baner')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('Office 605, Business Bay, Baner', $address->refresh()->address_line);
        $this->assertSame(1, Address::query()->count());

        $component->call('remove', $address->id)->assertDispatched('address-removed');

        $this->assertSame(0, Address::query()->count());
    }

    public function test_the_address_form_reports_each_invalid_field_specifically(): void
    {
        Livewire::actingAs($this->customer)
            ->test(AddressBook::class)
            ->call('addAddress')
            ->set('contactName', '')
            ->set('contactPhone', '0000000000')
            ->set('addressLine', '')
            ->set('city', '')
            ->set('pincode', '04110')
            ->call('save')
            ->assertHasErrors([
                'contactName' => 'required',
                'contactPhone' => 'regex',
                'addressLine' => 'required',
                'city' => 'required',
                'pincode' => 'regex',
            ])
            ->assertSee('Please enter the name the delivery is for.')
            ->assertSee('Please enter the flat, building and street.')
            ->assertSee('Enter a valid 6-digit Indian pincode, for example 411001.')
            // The first invalid field in on-screen order, not in validator order.
            ->assertDispatched('crud-focus-invalid', field: 'contactName');

        $this->assertSame(0, Address::query()->count());
    }

    public function test_setting_a_default_moves_the_flag_and_leaves_exactly_one(): void
    {
        $home = $this->makeAddress();
        $office = $this->makeAddress(['label' => 'Office']);

        Livewire::actingAs($this->customer)
            ->test(AddressBook::class)
            ->call('makeDefaultAddress', $office->id)
            ->assertDispatched('address-default-set');

        $this->assertFalse($home->refresh()->is_default);
        $this->assertTrue($office->refresh()->is_default);
        $this->assertSame(1, Address::query()->where('is_default', true)->count());
    }

    /**
     * The IDOR check. Every operation on the book takes an id from the browser,
     * so every one of them must find nothing when the id is somebody else's.
     */
    public function test_another_customers_address_cannot_be_read_edited_removed_or_promoted(): void
    {
        $stranger = User::query()->create([
            'name' => 'Stranger',
            'email' => 'screens-stranger@zooneone.test',
            'password' => 'password',
            'role' => UserRole::Customer->value,
            'is_active' => true,
        ]);

        $theirs = $this->makeAddress(['label' => 'Theirs'], $stranger);
        $mine = $this->makeAddress();

        $component = Livewire::actingAs($this->customer)->test(AddressBook::class);

        $component->call('edit', $theirs->id)
            ->assertDispatched('address-missing')
            ->assertSet('showForm', false);

        $component->call('remove', $theirs->id)->assertDispatched('address-missing');
        $component->call('makeDefaultAddress', $theirs->id)->assertDispatched('address-missing');

        $theirs->refresh();

        $this->assertSame('Theirs', $theirs->label);
        $this->assertTrue($theirs->is_default, "the stranger's own default must be untouched");
        $this->assertSame(2, Address::query()->count());

        // And the book this customer sees holds only their own row.
        $book = app(AddressRepositoryContract::class)->allForCustomer((int) $this->customer->id);

        $this->assertCount(1, $book);
        $this->assertSame((int) $mine->id, (int) $book->first()->id);
    }

    /**
     * A saved address id cannot be smuggled into the form either: the component
     * re-resolves `editingId` against the signed-in account before it saves.
     */
    public function test_a_smuggled_editing_id_cannot_overwrite_another_customers_address(): void
    {
        $stranger = User::query()->create([
            'name' => 'Stranger Two',
            'email' => 'screens-stranger-2@zooneone.test',
            'password' => 'password',
            'role' => UserRole::Customer->value,
            'is_active' => true,
        ]);

        $theirs = $this->makeAddress(['label' => 'Theirs'], $stranger);

        Livewire::actingAs($this->customer)
            ->test(AddressBook::class)
            ->call('addAddress')
            ->set('editingId', $theirs->id)
            ->set('contactName', 'Smoke Shopper')
            ->set('contactPhone', '9900110044')
            ->set('addressLine', 'Hijacked Lane')
            ->set('city', 'Pune')
            ->set('pincode', '411001')
            ->call('save')
            ->assertDispatched('address-missing');

        $this->assertSame('Theirs', $theirs->refresh()->label);
        $this->assertSame('14 Market Lane', $theirs->address_line);
        $this->assertSame(1, Address::query()->count());
    }

    /* ------------------------------------------------------------ dashboard */

    public function test_the_dashboard_counts_only_this_customers_own_rows(): void
    {
        $item = $this->makePublishedItem();

        $this->makeOrder([[$item, 2]]);
        $this->addToBasket($item, 3);
        $this->makeAddress();

        $stranger = User::query()->create([
            'name' => 'Stranger Three',
            'email' => 'screens-stranger-3@zooneone.test',
            'password' => 'password',
            'role' => UserRole::Customer->value,
            'is_active' => true,
        ]);

        $this->makeAddress(['label' => 'Not mine'], $stranger);

        Livewire::actingAs($this->customer)
            ->test(AccountDashboard::class)
            ->assertViewHas('orderCount', 1)
            ->assertViewHas('basketCount', 1)
            ->assertViewHas('cartUnits', 3)
            ->assertViewHas('addressCount', 1)
            ->assertSee('Orders placed');
    }
}
