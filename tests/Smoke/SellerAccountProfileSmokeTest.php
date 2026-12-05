<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Modules\Seller\Account\Livewire\AccountProfileForm;
use Tests\Smoke\Concerns\BuildsASellerStore;
use Tests\TestCase;

/**
 * Account → Profile: the seller's own login details.
 *
 * The screen edits the `users` row, not the `sellers` row, and the two things
 * worth proving are that the password section is optional and that it cannot
 * be used to escalate anything:
 *
 *   1. Saving with the password boxes empty changes details only.
 *   2. A new password needs the current one proved first.
 *   3. `role` and `is_active` are not on the form, so neither can be posted.
 *
 *   php artisan test --testsuite=Smoke
 */
final class SellerAccountProfileSmokeTest extends TestCase
{
    use BuildsASellerStore, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildApprovedStore('smoke-account');
    }

    public function test_the_form_opens_on_the_signed_in_accounts_own_details(): void
    {
        Livewire::actingAs($this->owner)
            ->test(AccountProfileForm::class)
            ->assertSet('form.name', 'Smoke Seller')
            ->assertSet('form.email', $this->owner->email)
            // Never pre-filled, in either direction.
            ->assertSet('form.password', '')
            ->assertSet('form.current_password', '');
    }

    public function test_details_save_without_touching_the_password(): void
    {
        $hashBefore = $this->owner->password;

        Livewire::actingAs($this->owner)
            ->test(AccountProfileForm::class)
            ->set('form.name', 'Renamed Owner')
            ->set('form.email', 'Renamed.Owner@ZooneOne.test')
            ->set('form.phone', '9812345670')
            ->call('submit')
            ->assertHasNoErrors();

        $this->owner->refresh();

        $this->assertSame('Renamed Owner', $this->owner->name);
        // Lowercased on the way in, so the login lookup still matches.
        $this->assertSame('renamed.owner@zooneone.test', $this->owner->email);
        $this->assertSame('9812345670', $this->owner->phone);
        $this->assertSame($hashBefore, $this->owner->password);
    }

    public function test_an_email_another_account_already_uses_is_refused(): void
    {
        User::query()->create([
            'name' => 'Someone Else',
            'email' => 'taken@zooneone.test',
            'password' => 'password',
            'role' => UserRole::Seller,
            'is_active' => true,
        ]);

        Livewire::actingAs($this->owner)
            ->test(AccountProfileForm::class)
            ->set('form.email', 'taken@zooneone.test')
            ->call('submit')
            ->assertHasErrors(['form.email' => 'unique']);
    }

    /** Saving the form unchanged must not read as "that email is taken". */
    public function test_the_accounts_own_email_is_not_a_clash_with_itself(): void
    {
        Livewire::actingAs($this->owner)
            ->test(AccountProfileForm::class)
            ->call('submit')
            ->assertHasNoErrors();
    }

    public function test_a_new_password_needs_the_current_one(): void
    {
        $hashBefore = $this->owner->password;

        Livewire::actingAs($this->owner)
            ->test(AccountProfileForm::class)
            ->set('form.password', 'a-new-secret')
            ->set('form.password_confirmation', 'a-new-secret')
            ->call('submit')
            ->assertHasErrors(['form.current_password' => 'required_with']);

        $this->assertSame($hashBefore, $this->owner->refresh()->password);
    }

    public function test_a_wrong_current_password_is_refused(): void
    {
        Livewire::actingAs($this->owner)
            ->test(AccountProfileForm::class)
            ->set('form.current_password', 'not-my-password')
            ->set('form.password', 'a-new-secret')
            ->set('form.password_confirmation', 'a-new-secret')
            ->call('submit')
            ->assertHasErrors(['form.current_password' => 'current_password']);
    }

    public function test_two_different_new_passwords_are_refused(): void
    {
        Livewire::actingAs($this->owner)
            ->test(AccountProfileForm::class)
            ->set('form.current_password', 'password')
            ->set('form.password', 'a-new-secret')
            ->set('form.password_confirmation', 'a-different-secret')
            ->call('submit')
            ->assertHasErrors(['form.password' => 'same']);
    }

    public function test_a_short_new_password_is_refused(): void
    {
        Livewire::actingAs($this->owner)
            ->test(AccountProfileForm::class)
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
            ->test(AccountProfileForm::class)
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

    public function test_a_bad_contact_number_is_refused_with_its_own_message(): void
    {
        Livewire::actingAs($this->owner)
            ->test(AccountProfileForm::class)
            ->set('form.phone', '12345')
            ->call('submit')
            ->assertHasErrors(['form.phone' => 'regex']);
    }

    /** No role or activation field exists, so neither can be posted at one. */
    public function test_the_form_carries_no_privilege_fields(): void
    {
        $form = Livewire::actingAs($this->owner)->test(AccountProfileForm::class)->get('form');

        $this->assertSame(
            ['name', 'email', 'phone', 'current_password', 'password', 'password_confirmation'],
            array_keys($form),
        );

        Livewire::actingAs($this->owner)
            ->test(AccountProfileForm::class)
            ->set('form.role', UserRole::Admin->value)
            ->call('submit');

        $this->assertSame(UserRole::Seller, $this->owner->refresh()->role);
    }
}
