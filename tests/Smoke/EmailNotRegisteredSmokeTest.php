<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Auth\RequestEmailOtpAction;
use App\Enums\EmailCodeOutcome;
use App\Enums\EmailOtpPurpose;
use App\Enums\UserRole;
use App\Mail\LoginOtpMail;
use App\Models\EmailOtp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Defer\DeferredCallbackCollection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Customer\Account\Livewire\LoginRegister;
use Modules\Customer\Account\Livewire\OtpLogin;
use Modules\Seller\Auth\Livewire\EmailCodeSignIn;
use Modules\Seller\Auth\Livewire\Register;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

/**
 * The Email side of both sign-in screens tells an address with no account to
 * create one first (owner, 29/12/2026), without letting anybody check a list
 * of addresses or see that another kind of account has one.
 *
 *   php artisan test --filter=EmailNotRegisteredSmokeTest
 */
final class EmailNotRegisteredSmokeTest extends TestCase
{
    use RefreshDatabase;

    private const SWITCHED_OFF = 'This account is switched off. Please contact support.';

    private const BUTTON = 'wire:click="createAccount"';

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->account('shopper', UserRole::Customer);
        $this->account('vendor', UserRole::Seller);
        $this->account('helper', UserRole::SellerStaff);
        $this->account('boss', UserRole::Admin);
    }

    /** @return array<string, array{0: class-string, 1: string, 2: string, 3: list<string>, 4: UserRole}> */
    public static function screens(): array
    {
        return [
            'customer' => [OtpLogin::class, 'This email address is not registered. Please create an account first, then sign in.',
                'shopper', ['vendor', 'helper', 'boss'], UserRole::Customer],
            'seller' => [EmailCodeSignIn::class, 'This email address is not registered. Please create your seller account first, then sign in.',
                'vendor', ['shopper', 'boss'], UserRole::Seller],
        ];
    }

    #[DataProvider('screens')]
    public function test_an_address_with_no_account_is_told_under_the_field_with_a_button(string $screen, string $message): void
    {
        $this->ask($screen, 'nobody')
            ->assertHasErrors('email')->assertSet('step', 'email')->assertSet('notRegistered', true)
            ->assertSee($message)->assertSeeHtml(self::BUTTON)
            ->assertDispatched('crud-focus-invalid', field: 'email');

        $this->assertSame(0, EmailOtp::query()->count());
        Mail::assertNothingSent();
    }

    /** @param  list<string>  $others */
    #[DataProvider('screens')]
    public function test_another_kind_of_account_reads_exactly_like_no_account(string $screen, string $message, string $own, array $others): void
    {
        $unknown = $this->pageOf($this->ask($screen, 'nobody'));

        foreach ($others as $name) {
            $this->assertSame($unknown, $this->pageOf($this->ask($screen, $name)->assertSee($message)), $name);
        }

        $this->assertSame(0, EmailOtp::query()->count());
        Mail::assertNothingSent();
    }

    /** @param  list<string>  $others */
    #[DataProvider('screens')]
    public function test_a_switched_off_account_is_not_told_to_register(string $screen, string $message, string $own, array $others, UserRole $role): void
    {
        $this->account('blocked', $role, active: false);

        $this->ask($screen, 'blocked')
            ->assertHasErrors('email')->assertSet('step', 'email')->assertSet('notRegistered', false)
            ->assertSee(self::SWITCHED_OFF)->assertDontSee('not registered')->assertDontSeeHtml(self::BUTTON)
            ->assertDispatched('crud-focus-invalid', field: 'email');

        $this->assertSame(0, EmailOtp::query()->count());
        Mail::assertNothingSent();
    }

    #[DataProvider('screens')]
    public function test_the_button_goes_away_when_another_address_is_sent(string $screen, string $message, string $own): void
    {
        $page = $this->ask($screen, 'nobody')->assertSeeHtml(self::BUTTON);

        $page->set('email', 'not-an-address')->call('sendCode')->assertHasErrors('email')
            ->assertSet('notRegistered', false)->assertDontSeeHtml(self::BUTTON);

        $page->set('email', 'nobody@zooneone.test')->call('sendCode')->assertSeeHtml(self::BUTTON)
            ->set('email', $own.'@zooneone.test')->call('sendCode')
            ->assertHasNoErrors()->assertSet('step', 'code')->assertSet('notRegistered', false)->assertSee('has been sent')
            ->call('changeEmail')->assertSet('step', 'email')->assertDontSeeHtml(self::BUTTON);

        $this->expectException(CannotUpdateLockedPropertyException::class);
        $page->set('notRegistered', true);
    }

    /** Every address counts, registered or not, so the answer cannot be read off a list. */
    #[DataProvider('screens')]
    public function test_one_connection_may_check_ten_addresses_an_hour(string $screen, string $message, string $own): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->ask($screen, "nobody{$i}")->assertSee($message);
        }

        foreach ([$own, 'nobody'] as $name) {
            $this->ask($screen, $name)->assertHasErrors('email')->assertSet('step', 'email')->assertSet('notRegistered', false)
                ->assertSee('Too many attempts')->assertDontSee('not registered')->assertDontSeeHtml(self::BUTTON);
        }
        Mail::assertNothingSent();

        $this->travel(61)->minutes();
        $this->ask($screen, $own)->assertHasNoErrors()->assertSet('step', 'code');
    }

    public function test_the_customer_button_opens_create_account_with_the_address_filled_in(): void
    {
        $this->ask(OtpLogin::class, 'Nobody')->call('createAccount')
            ->assertDispatched('start-register', email: 'nobody@zooneone.test');

        $page = Livewire::test(LoginRegister::class)->set('via', 'email')->set('phone', '9811100011')
            ->dispatch('start-register', email: 'nobody@zooneone.test')
            ->assertSet('mode', 'register')->assertSet('email', 'nobody@zooneone.test')->assertSet('phone', '9811100011')
            ->assertSee('Create your account')->assertSeeHtml('id="reg-email"');

        // The mobile button still brings the number only.
        $page->dispatch('start-register', phone: '9811100099')
            ->assertSet('phone', '9811100099')->assertSet('email', 'nobody@zooneone.test');
    }

    public function test_the_seller_button_opens_seller_registration_with_the_address_filled_in(): void
    {
        $this->ask(EmailCodeSignIn::class, 'Nobody')->call('createAccount')->assertRedirect(route('seller.register'));

        Livewire::test(Register::class)->assertSet('email', 'nobody@zooneone.test')->assertSet('phone', '')->assertSet('otpSent', false);
    }

    public function test_seller_registration_opened_by_itself_starts_empty(): void
    {
        Livewire::test(Register::class)->assertSet('email', '')->assertSet('phone', '');
    }

    public function test_the_answer_does_not_wait_for_the_mail_server(): void
    {
        $outcome = app(RequestEmailOtpAction::class)->handle('vendor@zooneone.test', null, EmailOtpPurpose::SellerSignIn);

        $this->assertSame(EmailCodeOutcome::Sent, $outcome);
        $this->assertSame(1, EmailOtp::query()->count());
        Mail::assertNothingSent();

        app(DeferredCallbackCollection::class)->invoke();
        Mail::assertSent(LoginOtpMail::class, fn (LoginOtpMail $mail): bool => $mail->hasTo('vendor@zooneone.test'));
    }

    #[DataProvider('screens')]
    public function test_a_mail_failure_is_logged_and_does_not_break_the_screen(string $screen, string $message, string $own): void
    {
        $this->withoutDefer();
        Mail::shouldReceive('to')->once()->andThrow(new RuntimeException('Mail server is down'));
        Log::shouldReceive('warning')->once()->with('Login code could not be mailed.', \Mockery::type('array'));

        $this->ask($screen, $own)->assertHasNoErrors()->assertSet('step', 'code');
    }

    public function test_an_unknown_address_writes_no_row_and_sends_nothing(): void
    {
        app(RequestEmailOtpAction::class)->handle('nobody@zooneone.test');

        $this->assertSame(0, EmailOtp::query()->count());
        Mail::assertNothingSent();
    }

    public function test_a_seller_address_cannot_be_mailed_a_storefront_code(): void
    {
        $this->account('seller', UserRole::Seller);

        app(RequestEmailOtpAction::class)->handle('seller@zooneone.test');

        $this->assertSame(0, EmailOtp::query()->count());
        Mail::assertNothingSent();
    }

    /** @param  class-string  $screen */
    private function ask(string $screen, string $name): Testable
    {
        return Livewire::test($screen)->set('email', $name.'@zooneone.test')->call('sendCode');
    }

    /** What the visitor sees; the typed address is only in the field. */
    private function pageOf(Testable $page): string
    {
        return (string) preg_replace('/\s+/', ' ', strip_tags($page->html(), ['button', 'input']));
    }

    private function account(string $name, UserRole $role, bool $active = true): User
    {
        return User::query()->create([
            'name' => 'Smoke Person', 'email' => $name.'@zooneone.test', 'password' => 'password',
            'role' => $role, 'is_active' => $active,
        ]);
    }
}
