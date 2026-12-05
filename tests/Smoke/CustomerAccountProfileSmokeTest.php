<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Modules\Customer\Account\Livewire\AccountProfile;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\TestCase;

/**
 * Account → My Profile: the signed-in customer correcting their own login.
 *
 * There is no id on the route and none in the component, so the only thing to
 * prove about ownership is the thing a form could still get wrong — that the
 * two fields which are not on it, `role` and `is_active`, stay where they were.
 *
 *   php artisan test --filter=CustomerAccountProfileSmokeTest
 */
final class CustomerAccountProfileSmokeTest extends TestCase
{
    use BuildsACustomerBasket;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('account-profile');
    }

    /* -------------------------------------------------------------- profile */

    public function test_the_profile_saves_the_account_details_through_the_action(): void
    {
        Livewire::actingAs($this->customer)
            ->test(AccountProfile::class)
            ->call('edit')
            ->set('name', '  Smoke Shopper ')
            // Mixed case on purpose: AccountDetailsData lowercases it, because
            // the login lookup is case-sensitive under utf8mb4_bin.
            ->set('email', 'Smoke.Shopper@Example.COM')
            ->set('phone', '9876509876')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('profile-saved');

        $this->customer->refresh();

        $this->assertSame('Smoke Shopper', $this->customer->name);
        $this->assertSame('smoke.shopper@example.com', $this->customer->email);
        $this->assertSame('9876509876', $this->customer->phone);
    }

    public function test_the_profile_refuses_a_bad_phone_with_its_own_message(): void
    {
        Livewire::actingAs($this->customer)
            ->test(AccountProfile::class)
            ->call('edit')
            ->set('phone', '12345')
            ->call('save')
            ->assertHasErrors(['phone' => 'regex'])
            ->assertSee('Enter a 10-digit mobile number starting with 6, 7, 8 or 9.')
            ->assertDispatched('crud-focus-invalid', field: 'phone');
    }

    public function test_a_password_change_needs_the_current_password_and_then_takes_effect(): void
    {
        Livewire::actingAs($this->customer)
            ->test(AccountProfile::class)
            ->call('edit')
            ->set('password', 'brand-new-password')
            ->set('passwordConfirmation', 'brand-new-password')
            ->call('save')
            ->assertHasErrors(['currentPassword' => 'required_with'])
            ->assertSee('Enter your current password to set a new one.');

        $this->assertTrue(Hash::check('password', $this->customer->refresh()->password));

        Livewire::actingAs($this->customer)
            ->test(AccountProfile::class)
            ->call('edit')
            ->set('currentPassword', 'password')
            ->set('password', 'brand-new-password')
            ->set('passwordConfirmation', 'brand-new-password')
            ->call('save')
            ->assertHasNoErrors()
            // The plaintext must never ride back to the browser.
            ->assertSet('password', '')
            ->assertSet('currentPassword', '')
            ->assertSet('passwordConfirmation', '');

        $this->assertTrue(Hash::check('brand-new-password', $this->customer->refresh()->password));
    }

    public function test_the_profile_cannot_change_its_own_role(): void
    {
        Livewire::actingAs($this->customer)
            ->test(AccountProfile::class)
            ->call('edit')
            ->set('name', 'Still A Shopper')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(UserRole::Customer, $this->customer->refresh()->role);
        $this->assertTrue($this->customer->is_active);
    }
}
