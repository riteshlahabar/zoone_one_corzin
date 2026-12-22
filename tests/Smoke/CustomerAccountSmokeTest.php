<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Customer\Data\AddressData;
use App\Actions\Customer\Data\CustomerRegistrationData;
use App\Actions\Customer\DeleteAddressAction;
use App\Actions\Customer\RegisterCustomerAction;
use App\Actions\Customer\SaveAddressAction;
use App\Actions\Customer\SetDefaultAddressAction;
use App\Enums\UserRole;
use App\Models\Address;
use App\Models\User;
use App\Repositories\Contracts\AddressRepositoryContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use InvalidArgumentException;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\TestCase;

/**
 * Signing up and keeping an address book: the two things a customer does
 * before they ever reach a basket.
 *
 *   php artisan test --testsuite=Smoke
 */
final class CustomerAccountSmokeTest extends TestCase
{
    use BuildsACustomerBasket;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('account');
    }

    public function test_a_signup_is_always_an_active_customer(): void
    {
        $user = app(RegisterCustomerAction::class)->handle(
            CustomerRegistrationData::fromArray([
                'name' => '  Riya Shah ',
                'email' => ' Riya@Example.COM ',
                'phone' => '9876501234',
                'password' => 'secret-password',
            ]),
        );

        $this->assertSame('Riya Shah', $user->name);
        $this->assertSame('riya@example.com', $user->email);
        $this->assertSame(UserRole::Customer, $user->role);
        $this->assertTrue($user->is_active);
        $this->assertTrue($user->canSignIn());
        $this->assertTrue(Hash::check('secret-password', $user->password));
    }

    public function test_a_signup_cannot_name_its_own_role(): void
    {
        $data = CustomerRegistrationData::fromArray([
            'name' => 'Sneaky',
            'email' => 'sneaky@example.com',
            'phone' => '9876501235',
            'password' => 'secret-password',
            // Posted alongside the real fields, and dropped by the data object.
            'role' => UserRole::Admin->value,
            'is_active' => false,
        ]);

        $user = app(RegisterCustomerAction::class)->handle($data);

        $this->assertSame(UserRole::Customer, $user->role);
        $this->assertFalse($user->isAdmin());
    }

    /** The mobile is required since 22/12/2026: it is how the customer signs in. */
    public function test_the_mobile_is_kept_trimmed(): void
    {
        $user = app(RegisterCustomerAction::class)->handle(
            CustomerRegistrationData::fromArray([
                'name' => 'Phone Shopper',
                'email' => 'phone@example.com',
                'phone' => ' 9876501236 ',
                'password' => 'secret-password',
            ]),
        );

        $this->assertSame('9876501236', $user->phone);
    }

    public function test_the_first_address_becomes_the_default(): void
    {
        $first = $this->makeAddress();
        $second = $this->makeAddress(['label' => 'Office']);

        $this->assertTrue($first->is_default);
        $this->assertFalse($second->is_default);
    }

    public function test_an_address_cannot_post_its_own_default_flag(): void
    {
        $this->makeAddress();

        $second = app(SaveAddressAction::class)->handle(
            $this->customer,
            AddressData::fromArray([
                'label' => 'Office',
                'contact_name' => 'Smoke Customer',
                'contact_phone' => '9900110044',
                'address_line' => '9 Work Road',
                'city' => 'Pune',
                'pincode' => '411002',
                'lat' => '',
                'lng' => '',
                'is_default' => true,
                'customer_id' => 9999,
            ]),
        );

        $this->assertFalse($second->is_default);
        $this->assertSame((int) $this->customer->id, (int) $second->customer_id);
    }

    public function test_making_one_the_default_clears_the_rest(): void
    {
        $first = $this->makeAddress();
        $second = $this->makeAddress(['label' => 'Office']);

        app(SetDefaultAddressAction::class)->handle($second);

        $this->assertFalse($first->refresh()->is_default);
        $this->assertTrue($second->refresh()->is_default);

        $addresses = app(AddressRepositoryContract::class);

        $this->assertSame((int) $second->id, (int) $addresses
            ->defaultForCustomer((int) $this->customer->id)->id);
        $this->assertSame(1, Address::query()->where('is_default', true)->count());
    }

    public function test_the_book_lists_the_default_first(): void
    {
        $this->makeAddress();
        $second = $this->makeAddress(['label' => 'Office']);

        app(SetDefaultAddressAction::class)->handle($second);

        $book = app(AddressRepositoryContract::class)->allForCustomer((int) $this->customer->id);

        $this->assertSame('Office', $book->first()->label);
        $this->assertSame(2, app(AddressRepositoryContract::class)
            ->countForCustomer((int) $this->customer->id));
    }

    public function test_editing_an_address_updates_the_row_it_was_given(): void
    {
        $address = $this->makeAddress();

        app(SaveAddressAction::class)->handle(
            $this->customer,
            AddressData::fromArray([
                'label' => 'Home',
                'contact_name' => 'Smoke Customer',
                'contact_phone' => '9900110045',
                'address_line' => '14 Market Lane, Flat 3',
                'city' => 'Pune',
                'pincode' => '411001',
                'lat' => '18.5230000',
                'lng' => '73.8590000',
            ]),
            $address,
        );

        $address->refresh();

        $this->assertSame(1, Address::query()->count());
        $this->assertSame('14 Market Lane, Flat 3', $address->address_line);
        $this->assertSame('9900110045', $address->contact_phone);
        $this->assertSame('14 Market Lane, Flat 3, Pune, 411001', $address->summary());
    }

    public function test_deleting_the_default_promotes_what_is_left(): void
    {
        $first = $this->makeAddress();
        $second = $this->makeAddress(['label' => 'Office']);

        app(DeleteAddressAction::class)->handle($first);

        $this->assertSame(1, Address::query()->count());
        $this->assertTrue($second->refresh()->is_default);
    }

    public function test_deleting_the_last_address_leaves_an_empty_book(): void
    {
        $only = $this->makeAddress();

        app(DeleteAddressAction::class)->handle($only);

        $addresses = app(AddressRepositoryContract::class);

        $this->assertSame(0, $addresses->countForCustomer((int) $this->customer->id));
        $this->assertNull($addresses->defaultForCustomer((int) $this->customer->id));
    }

    public function test_another_customers_address_is_unreachable_and_unsaveable(): void
    {
        $stranger = User::query()->create([
            'name' => 'Stranger',
            'email' => 'account-stranger@zooneone.test',
            'password' => 'password',
            'role' => UserRole::Customer->value,
            'is_active' => true,
        ]);

        $mine = $this->makeAddress();

        $addresses = app(AddressRepositoryContract::class);

        $this->assertNull($addresses->findForCustomer((int) $mine->id, (int) $stranger->id));
        $this->assertNotNull($addresses->findForCustomer((int) $mine->id, (int) $this->customer->id));

        $this->expectException(InvalidArgumentException::class);

        app(SaveAddressAction::class)->handle(
            $stranger,
            AddressData::fromArray([
                'label' => 'Stolen',
                'contact_name' => 'Stranger',
                'contact_phone' => '9900110099',
                'address_line' => '1 Elsewhere',
                'city' => 'Pune',
                'pincode' => '411001',
                'lat' => '',
                'lng' => '',
            ]),
            $mine,
        );
    }

    public function test_an_unpinned_address_stores_no_coordinates(): void
    {
        $typed = $this->makeAddress(['lat' => '', 'lng' => '']);

        $this->assertNull($typed->lat);
        $this->assertNull($typed->lng);
        $this->assertFalse($typed->hasCoordinates());
    }
}
