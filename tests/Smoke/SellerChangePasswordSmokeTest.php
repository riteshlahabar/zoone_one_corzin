<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Modules\Seller\Account\Livewire\ChangePasswordForm;
use Tests\Smoke\Concerns\BuildsASellerStore;
use Tests\TestCase;

/**
 * Account → Change password: the current password is proved first, and no
 * other column of the `users` row can be posted.
 *
 *   php artisan test --filter=SellerChangePasswordSmokeTest
 */
final class SellerChangePasswordSmokeTest extends TestCase
{
    use BuildsASellerStore, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildApprovedStore('smoke-account');
    }

    public function test_a_new_password_needs_the_current_one(): void
    {
        $hashBefore = $this->owner->password;

        Livewire::actingAs($this->owner)
            ->test(ChangePasswordForm::class)
            ->set('form.password', 'a-new-secret')
            ->set('form.password_confirmation', 'a-new-secret')
            ->call('submit')
            ->assertHasErrors(['form.current_password' => 'required']);

        $this->assertSame($hashBefore, $this->owner->refresh()->password);
    }

    public function test_a_wrong_current_password_is_refused(): void
    {
        Livewire::actingAs($this->owner)
            ->test(ChangePasswordForm::class)
            ->set('form.current_password', 'not-my-password')
            ->set('form.password', 'a-new-secret')
            ->set('form.password_confirmation', 'a-new-secret')
            ->call('submit')
            ->assertHasErrors(['form.current_password' => 'current_password']);
    }

    public function test_two_different_new_passwords_are_refused(): void
    {
        Livewire::actingAs($this->owner)
            ->test(ChangePasswordForm::class)
            ->set('form.current_password', 'password')
            ->set('form.password', 'a-new-secret')
            ->set('form.password_confirmation', 'a-different-secret')
            ->call('submit')
            ->assertHasErrors(['form.password' => 'same']);
    }

    public function test_a_short_new_password_is_refused(): void
    {
        Livewire::actingAs($this->owner)
            ->test(ChangePasswordForm::class)
            ->set('form.current_password', 'password')
            ->set('form.password', 'short')
            ->set('form.password_confirmation', 'short')
            ->call('submit')
            ->assertHasErrors(['form.password' => 'min']);
    }

    /** The whole point: the new password works and the old one stops working. */
    public function test_the_password_changes_when_the_current_one_is_proved(): void
    {
        Livewire::actingAs($this->owner)
            ->test(ChangePasswordForm::class)
            ->set('form.current_password', 'password')
            ->set('form.password', 'a-new-secret')
            ->set('form.password_confirmation', 'a-new-secret')
            ->call('submit')
            ->assertHasNoErrors()
            // Nothing in plaintext is carried back to the browser.
            ->assertSet('form.password', '')
            ->assertSet('form.current_password', '');

        $this->owner->refresh();

        $this->assertTrue(Hash::check('a-new-secret', $this->owner->password));
        $this->assertFalse(Hash::check('password', $this->owner->password));
    }

    /** No role or activation field exists, so neither can be posted at one. */
    public function test_the_form_carries_no_privilege_fields(): void
    {
        $form = Livewire::actingAs($this->owner)->test(ChangePasswordForm::class)->get('form');

        $this->assertSame(
            ['current_password', 'password', 'password_confirmation'],
            array_keys($form),
        );

        Livewire::actingAs($this->owner)
            ->test(ChangePasswordForm::class)
            ->set('form.role', UserRole::Admin->value)
            ->call('submit');

        $this->assertSame(UserRole::Seller, $this->owner->refresh()->role);
    }
}
