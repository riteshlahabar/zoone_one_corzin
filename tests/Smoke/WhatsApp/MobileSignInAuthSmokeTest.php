<?php

declare(strict_types=1);

namespace Tests\Smoke\WhatsApp;

use App\Enums\UserRole;
use App\Models\PhoneOtp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Customer\Account\Livewire\LoginRegister;
use Modules\Customer\Account\Livewire\MobileCodeSignIn;
use Tests\Smoke\WhatsApp\Concerns\FakesWhatsAppEngine;
use Tests\TestCase;

/**
 * The mobile sign-in screen, case by case (owner, 22/12/2026): unknown
 * numbers go to Create account, panel numbers read the same, switched-off
 * customers are told, and a code only ever opens the account it was sent for.
 *
 *   php artisan test --filter=MobileSignInAuthSmokeTest
 */
final class MobileSignInAuthSmokeTest extends TestCase
{
    use FakesWhatsAppEngine;
    use RefreshDatabase;

    private const NOT_REGISTERED = 'This number is not registered. Please create an account first.';

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fakeEngine();
        Mail::fake();
        $this->customer = $this->user('9811100011', UserRole::Customer);
    }

    public function test_create_account_opens_that_tab_with_the_number_filled_in(): void
    {
        $this->send('98111 00099')->assertSet('notRegistered', true)->assertSee(self::NOT_REGISTERED)
            ->call('createAccount')->assertDispatched('start-register', phone: '9811100099');

        Livewire::test(LoginRegister::class)->dispatch('start-register', phone: '9811100099')
            ->assertSet('mode', 'register')->assertSet('phone', '9811100099')
            ->assertSee('Create your account')->assertSeeHtml('id="reg-phone"');

        $this->assertSame(0, PhoneOtp::query()->count());
        $this->assertSame([], $this->sentToEngine);
    }

    public function test_seller_and_admin_numbers_read_like_unknown_ones_and_get_nothing(): void
    {
        $this->user('9811100022', UserRole::Seller);
        $this->user('9811100033', UserRole::Admin);

        foreach (['9811100022', '9811100033'] as $phone) {
            $this->send($phone)->assertHasErrors('phone')->assertSet('step', 'phone')
                ->assertSee(self::NOT_REGISTERED)->assertDontSee('seller')->assertDontSee('admin');
        }

        $this->assertSame(0, PhoneOtp::query()->count());
        $this->assertSame([], $this->sentToEngine);
        Mail::assertNothingSent();
        $this->assertGuest();
    }

    public function test_a_switched_off_customer_is_refused_with_a_clear_message(): void
    {
        $this->user('9811100044', UserRole::Customer, active: false);

        $this->send('9811100044')->assertSet('step', 'phone')->assertSet('notRegistered', false)
            ->assertSee('This account is switched off. Please contact support.')->assertDontSee('Create account</button>', false);
        $this->assertSame([], $this->sentToEngine);

        // Switched off after the code went out: the code no longer opens it.
        $screen = $this->send('9811100011');
        $this->customer->forceFill(['is_active' => false])->save();
        $screen->set('code', $this->lastCode())->call('verify')->assertHasErrors('phone')
            ->assertSee('That account cannot be signed in to.');
        $this->assertGuest();
    }

    public function test_a_wrong_code_and_an_expired_code_are_refused(): void
    {
        $screen = $this->send('9811100011');
        $code = $this->lastCode();

        $screen->set('code', $this->other($code))->call('verify')->assertHasErrors('code')->assertSee('That code is not right');
        $this->travel(11)->minutes();
        $screen->set('code', $code)->call('verify')->assertHasErrors('code')->assertSee('That code has expired');
        $this->assertGuest();
    }

    public function test_an_old_code_stops_working_after_a_resend(): void
    {
        $screen = $this->send('9811100011');
        $old = $this->lastCode();
        $this->travel(MobileCodeSignIn::RESEND_AFTER + 1)->seconds();
        $screen->call('resend')->assertHasNoErrors();
        $new = $this->lastCode();

        if ($old !== $new) {
            $screen->set('code', $old)->call('verify')->assertHasErrors('code');
            $this->assertGuest();
        }

        $screen->set('code', $new)->call('verify')->assertHasNoErrors()->assertRedirect();
        $this->assertAuthenticatedAs($this->customer);
    }

    public function test_unknown_numbers_count_against_the_limits_so_they_cannot_be_checked_in_bulk(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->send('98222000'.str_pad((string) $i, 2, '0', STR_PAD_LEFT))->assertSee(self::NOT_REGISTERED);
        }

        // Ten lookups from one connection in an hour: the next is refused, even a real customer.
        $this->send('9811100011')->assertHasErrors('phone')->assertSee('Too many attempts')->assertSet('step', 'phone');
        $this->assertSame([], $this->sentToEngine);
    }

    public function test_a_code_only_opens_the_account_it_was_sent_for(): void
    {
        $other = $this->user('9811100055', UserRole::Customer);
        $screen = $this->send('9811100011');

        // Editing the number after the code went out changes nothing.
        $screen->set('phone', '9811100055')->set('code', $this->lastCode())->call('verify')->assertRedirect();
        $this->assertAuthenticatedAs($this->customer);
        $this->assertFalse(auth()->user()->is($other));

        $this->expectException(CannotUpdateLockedPropertyException::class);
        $this->send('9811100011')->set('sentTo', '9811100055');
    }

    public function test_the_session_is_renewed_on_sign_in_and_logout_ends_it(): void
    {
        $screen = $this->send('9811100011');
        $before = session()->getId();

        $screen->set('code', $this->lastCode())->call('verify')->assertRedirect();
        $this->assertAuthenticatedAs($this->customer);
        $this->assertNotSame($before, session()->getId());

        $this->post(route('customer.logout'))->assertRedirect(route('customer.home'));
        $this->assertGuest();
        $this->get(route('customer.account'))->assertRedirect();
    }

    private function send(string $phone): Testable
    {
        return Livewire::test(MobileCodeSignIn::class)->set('phone', $phone)->call('sendCode');
    }

    private function lastCode(): string
    {
        preg_match('/\b(\d{6})\b/', (string) end($this->sentToEngine)['message'], $m);

        return $m[1];
    }

    private function other(string $code): string
    {
        return $code === '000000' ? '111111' : '000000';
    }

    private function user(string $phone, UserRole $role, bool $active = true): User
    {
        return User::query()->create([
            'name' => 'User '.$phone, 'email' => "u{$phone}@zooneone.test", 'phone' => $phone,
            'password' => 'password', 'role' => $role, 'is_active' => $active,
        ]);
    }
}
