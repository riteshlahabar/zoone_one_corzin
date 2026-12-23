<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Auth\RequestSellerPasswordResetAction;
use App\Actions\Auth\ResetSellerPasswordAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Livewire\Mechanisms\HandleRequests\HandleRequests;
use Modules\Seller\Auth\Livewire\ForgotPassword;
use Modules\Seller\Auth\Livewire\Login;
use Tests\Smoke\Concerns\ResetsASellerPassword;
use Tests\TestCase;

/**
 * Seller "Forgot password": a mailed code plus a new password. What it
 * refuses is in SellerForgotPasswordSecuritySmokeTest.
 */
final class SellerForgotPasswordSmokeTest extends TestCase
{
    use RefreshDatabase, ResetsASellerPassword;

    public function test_the_login_page_links_to_the_screen_and_it_is_guest_only(): void
    {
        $this->get(route('seller.login', ['via' => 'email']))->assertOk()
            ->assertSee('href="'.url('/seller/forgot-password').'"', false)
            ->assertDontSee('Password recovery is not available online');

        $this->get(route('seller.password.forgot'))->assertOk()
            ->assertSee('Reset your password')
            ->assertSee('assets/seller-auth/partner.css', false);

        $this->actingAs($this->seller)->get(route('seller.password.forgot'))->assertRedirect();
    }

    public function test_a_seller_resets_the_password_and_signs_in_with_it(): void
    {
        $this->seller->forceFill(['remember_token' => 'old-token'])->save();

        $screen = $this->requestCode();

        $this->fill($screen, $this->mailedCode())
            ->assertHasNoErrors()
            ->assertRedirect(route('seller.login', ['via' => 'email']));

        $this->assertGuest();
        $this->get(route('seller.login', ['via' => 'email']))->assertSee('Your password has been changed.')->assertSee('id="loginPassword"', false);

        $this->seller->refresh();
        $this->assertTrue(Hash::check('new-password', $this->seller->password));
        $this->assertNotSame('old-token', $this->seller->remember_token);

        $login = Livewire::test(Login::class)->set('login', self::EMAIL);
        $login->set('password', 'old-password')->call('submit')->assertHasErrors('login');
        $login->set('password', 'new-password')->call('submit')->assertRedirect(route('seller.dashboard'));
        $this->assertAuthenticatedAs($this->seller);
    }

    public function test_a_reset_ends_this_sellers_sessions_only(): void
    {
        config(['session.driver' => 'database']);
        $row = ['ip_address' => '10.0.0.2', 'user_agent' => 'x', 'payload' => '', 'last_activity' => time()];
        DB::table('sessions')->insert([
            ['id' => 'stolen', 'user_id' => $this->seller->id, ...$row],
            ['id' => 'someone-else', 'user_id' => $this->seller->id + 999, ...$row],
        ]);

        app(RequestSellerPasswordResetAction::class)->handle(self::EMAIL);
        $this->reset($this->mailedCode());

        $this->assertSame(['someone-else'], DB::table('sessions')->pluck('id')->all());
    }

    public function test_a_wrong_code_is_refused_on_its_field(): void
    {
        $screen = $this->requestCode();

        $this->fill($screen, $this->wrongCode())
            ->assertHasErrors('code')
            ->assertNoRedirect()
            ->assertDispatched('crud-focus-invalid', field: 'code');

        $this->assertPasswordUnchanged();
    }

    public function test_an_expired_code_is_refused_even_after_a_wrong_guess(): void
    {
        $screen = $this->requestCode();
        $code = $this->mailedCode();

        // A guess rewrites the stored attempts; it must not extend the expiry.
        $this->travel(RequestSellerPasswordResetAction::VALID_MINUTES - 1)->minutes();
        $this->fill($screen, $this->wrongCode())->assertHasErrors('code');

        $this->travel(2)->minutes();
        $this->fill($screen, $code)->assertHasErrors('code');
        $this->assertPasswordUnchanged();
    }

    public function test_a_code_works_once_and_a_newer_code_replaces_it(): void
    {
        $request = app(RequestSellerPasswordResetAction::class);

        $request->handle(self::EMAIL);
        $first = $this->mailedCode();
        $request->handle(self::EMAIL);
        $second = $this->mailedCode();

        if ($first !== $second) {
            $this->assertRefused($first);
        }

        $this->reset($second);
        $this->assertRefused($second);
    }

    public function test_five_wrong_guesses_kill_the_code(): void
    {
        app(RequestSellerPasswordResetAction::class)->handle(self::EMAIL);

        for ($guess = 1; $guess <= ResetSellerPasswordAction::MAX_ATTEMPTS; $guess++) {
            $this->assertRefused($this->wrongCode());
        }

        $this->assertRefused($this->mailedCode());
        $this->assertPasswordUnchanged();
    }

    public function test_fields_are_checked_and_the_first_invalid_one_is_focused(): void
    {
        Livewire::test(ForgotPassword::class)->set('email', 'nope')->call('sendCode')
            ->assertHasErrors('email')
            ->assertDispatched('crud-focus-invalid', field: 'email');

        $this->requestCode()
            ->set('code', '123456')->set('password', 'short')->set('passwordConfirmation', 'other')
            ->call('resetPassword')
            ->assertHasErrors(['password' => 'min', 'passwordConfirmation' => 'same'])
            ->assertHasNoErrors('code')
            ->assertDispatched('crud-focus-invalid', field: 'password');
    }

    /** The real endpoint, mailer and deferred callback: the mail renders and goes out. */
    public function test_the_mail_goes_out_through_the_real_request(): void
    {
        $this->withDefer();
        // Undo setUp's fake: the configured test mailer (array) is wanted here.
        $this->app->forgetInstance('mail.manager');
        Mail::clearResolvedInstance('mail.manager');

        preg_match('/wire:snapshot="([^"]+)"/', (string) $this->get(route('seller.password.forgot'))->getContent(), $match);

        $this->withHeaders(['X-Livewire' => '1'])->postJson(app(HandleRequests::class)->getUpdateUri(), [
            '_token' => csrf_token(),
            'components' => [[
                'snapshot' => html_entity_decode($match[1], ENT_QUOTES),
                'updates' => ['email' => 'Seller@ZooneOne.test'],
                'calls' => [['path' => '', 'method' => 'sendCode', 'params' => []]],
            ]],
        ])->assertOk();

        $sent = app('mail.manager')->mailer()->getSymfonyTransport()->messages();
        $this->assertCount(1, $sent);
        $message = $sent->first()->getOriginalMessage();
        $this->assertSame(self::EMAIL, $message->getTo()[0]->getAddress());
        $this->assertSame(1, preg_match('/\b(\d{6})\b/', (string) $message->getTextBody(), $code));

        $this->reset($code[1]);
        $this->assertTrue(Hash::check('new-password', $this->seller->refresh()->password));
    }
}
