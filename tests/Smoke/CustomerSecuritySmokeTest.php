<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Repositories\Contracts\AccountSessionRepositoryContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Modules\Customer\Account\Livewire\AccountSecurity;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\TestCase;

/**
 * Account → Security and Help & Support (lane B).
 *
 *   php artisan test --filter=CustomerSecuritySmokeTest
 */
final class CustomerSecuritySmokeTest extends TestCase
{
    use BuildsACustomerBasket;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('security');
    }

    public function test_the_password_changes_only_with_the_current_one(): void
    {
        Livewire::actingAs($this->customer)
            ->test(AccountSecurity::class)
            ->set('currentPassword', 'wrong-password')
            ->set('password', 'brand-new-pass')
            ->set('passwordConfirmation', 'brand-new-pass')
            ->call('changePassword')
            ->assertHasErrors(['currentPassword' => 'current_password'])
            // Plaintext never rides back with the errors.
            ->assertSet('currentPassword', '')
            ->assertSet('password', '');

        $this->assertTrue(Hash::check('password', $this->customer->refresh()->password));

        Livewire::actingAs($this->customer)
            ->test(AccountSecurity::class)
            ->set('currentPassword', 'password')
            ->set('password', 'brand-new-pass')
            ->set('passwordConfirmation', 'brand-new-pass')
            ->call('changePassword')
            ->assertHasNoErrors()
            ->assertSet('password', '');

        $this->assertTrue(Hash::check('brand-new-pass', $this->customer->refresh()->password));
    }

    public function test_guessing_the_current_password_is_capped(): void
    {
        $screen = Livewire::actingAs($this->customer)->test(AccountSecurity::class);

        foreach (range(1, 5) as $_) {
            $screen->set('currentPassword', 'wrong-password')
                ->set('password', 'brand-new-pass')
                ->set('passwordConfirmation', 'brand-new-pass')
                ->call('changePassword')
                ->assertHasErrors(['currentPassword' => 'current_password']);
        }

        // Even the right password waits once the cap is reached.
        $screen->set('currentPassword', 'password')
            ->set('password', 'brand-new-pass')
            ->set('passwordConfirmation', 'brand-new-pass')
            ->call('changePassword')
            ->assertSee('Too many wrong passwords');

        $this->assertTrue(Hash::check('password', $this->customer->refresh()->password));
    }

    public function test_signing_out_other_devices_needs_the_password_and_keeps_this_one(): void
    {
        config(['session.driver' => 'database']);

        DB::table('sessions')->insert([
            ['id' => 'other-device', 'user_id' => $this->customer->id, 'ip_address' => '10.0.0.2',
                'user_agent' => 'Mozilla/5.0 (Linux; Android 14) Chrome/120', 'payload' => '', 'last_activity' => time()],
            ['id' => 'someone-else', 'user_id' => $this->customer->id + 999, 'ip_address' => '10.0.0.3',
                'user_agent' => 'x', 'payload' => '', 'last_activity' => time()],
        ]);

        $token = $this->customer->remember_token;

        Livewire::actingAs($this->customer)
            ->test(AccountSecurity::class)
            ->assertSee('Android · Chrome')
            ->set('signOutPassword', 'nope')
            ->call('signOutOthers')
            ->assertHasErrors(['signOutPassword' => 'current_password']);

        $this->assertSame(2, DB::table('sessions')->count());

        Livewire::actingAs($this->customer)
            ->test(AccountSecurity::class)
            ->set('signOutPassword', 'password')
            ->call('signOutOthers')
            ->assertHasNoErrors()
            ->assertSet('signOutPassword', '');

        // Only this customer's other row went; a different account's stayed.
        $this->assertFalse(DB::table('sessions')->where('id', 'other-device')->exists());
        $this->assertTrue(DB::table('sessions')->where('id', 'someone-else')->exists());
        $this->assertNotSame($token, $this->customer->refresh()->remember_token);
    }

    public function test_without_the_database_driver_the_screen_says_sessions_are_not_tracked(): void
    {
        $this->assertFalse(app(AccountSessionRepositoryContract::class)->isTracked());

        $this->actingAs($this->customer)
            ->get(route('customer.account.security'))
            ->assertOk()
            ->assertSee('Device tracking is not switched on');
    }

    public function test_help_hides_contact_lines_until_they_are_configured(): void
    {
        $this->actingAs($this->customer)
            ->get(route('customer.account.help'))
            ->assertOk()
            ->assertSee('Frequently asked questions')
            ->assertDontSee('mailto:', false);

        config(['support.email' => 'care@zooneone.test', 'support.phone' => '+91 98765 43210']);

        $this->actingAs($this->customer)
            ->get(route('customer.account.help'))
            ->assertSee('mailto:care@zooneone.test', false)
            ->assertSee('tel:+919876543210', false);
    }

    public function test_help_links_to_the_ticket_page_and_the_ticket_page_links_back(): void
    {
        $this->actingAs($this->customer)
            ->get(route('customer.account.help'))
            ->assertOk()
            ->assertSee('href="'.route('customer.account.support').'">Raise a ticket</a>', false);

        $this->actingAs($this->customer)
            ->get(route('customer.account.support'))
            ->assertOk()
            ->assertSee('href="'.route('customer.account.help').'"', false);
    }
}
