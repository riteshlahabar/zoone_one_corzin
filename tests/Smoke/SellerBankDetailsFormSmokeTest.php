<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\UserRole;
use App\Models\SellerBankAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Customer\Account\Livewire\AccountProfile;
use Modules\Customer\Account\Livewire\AccountSecurity;
use Modules\Seller\Account\Livewire\AccountProfileForm;
use Modules\Seller\Account\Livewire\BankDetailsForm;
use Tests\Smoke\Concerns\BuildsASellerStore;
use Tests\TestCase;

/**
 * The Bank details card on /seller/kyc: what a seller typed survives a refused
 * save, a corrected field loses its message, and a save says that it worked.
 */
final class SellerBankDetailsFormSmokeTest extends TestCase
{
    use BuildsASellerStore, RefreshDatabase;

    private const NUMBER = '50100012345678';

    private const OTHER_NUMBER = '60200099998888';

    protected function setUp(): void
    {
        parent::setUp();

        // No IFSC lookup leaves the machine: every one ends as "could not check".
        Http::preventStrayRequests();
        $this->buildApprovedStore('smoke-bank-form');
    }

    public function test_a_wrong_ifsc_does_not_wipe_the_account_number(): void
    {
        $form = $this->typed(['ifsc' => 'HDFC1234'])
            ->call('submit')
            ->assertHasErrors(['form.ifsc' => 'regex'])
            ->assertHasNoErrors(['form.account_number', 'form.account_number_confirmation'])
            ->assertSet('form.account_number', self::NUMBER)
            ->assertSet('form.account_number_confirmation', self::NUMBER);

        // Only the IFSC is corrected, as the seller would.
        $form->set('form.ifsc', 'HDFC0001234')->call('submit')->assertHasNoErrors();

        $this->assertSame(self::NUMBER, SellerBankAccount::query()->sole()->account_number);
    }

    public function test_a_new_number_for_a_saved_account_survives_a_wrong_ifsc(): void
    {
        $this->typed()->call('submit')->assertHasNoErrors();

        $this->typed([
            'account_number' => self::OTHER_NUMBER,
            'account_number_confirmation' => self::OTHER_NUMBER,
            'ifsc' => 'X',
        ])
            ->call('submit')
            ->assertSet('form.account_number', self::OTHER_NUMBER)
            ->assertDontSee(self::NUMBER)
            ->set('form.ifsc', 'SBIN0001234')
            ->call('submit')
            ->assertHasNoErrors();

        $this->assertSame(self::OTHER_NUMBER, SellerBankAccount::query()->sole()->account_number);
    }

    public function test_spaces_and_hyphens_are_removed_before_checking(): void
    {
        $this->typed([
            'account_number' => '5010 0012-3456 78',
            'account_number_confirmation' => " 5010\u{2013}0012\u{00A0}345678\t",
        ])->call('submit')->assertHasNoErrors();

        $this->assertSame(self::NUMBER, SellerBankAccount::query()->sole()->account_number);
    }

    public function test_an_ifsc_typed_with_spaces_is_accepted_and_the_format_still_holds(): void
    {
        $this->typed(['ifsc' => " hdfc 0001\u{00A0}234\t"])
            ->assertSet('form.ifsc', 'HDFC0001234')
            ->call('submit')->assertHasNoErrors();
        $this->assertSame('HDFC0001234', SellerBankAccount::query()->sole()->ifsc);

        foreach (['HDFC-0001234', 'HDFC 1001234', 'HDFC 0001 23'] as $wrong) {
            $this->typed(['ifsc' => $wrong])->call('submit')
                ->assertHasErrors(['form.ifsc' => 'regex'])
                ->assertSet('form.ifsc', str_replace(' ', '', $wrong))
                ->assertSet('form.account_number', self::NUMBER);
        }
    }

    public function test_letters_and_lengths_are_still_refused(): void
    {
        foreach (['5010001234AB', '1234 5678', '1234567890123456789', '- -'] as $number) {
            $this->typed(['account_number' => $number, 'account_number_confirmation' => $number])
                ->call('submit')
                ->assertHasErrors(['form.account_number']);
        }

        $this->assertSame(0, SellerBankAccount::query()->count());
    }

    /** The old redirect only changed the # of the address, so the browser never reloaded. */
    public function test_a_save_stays_on_the_page_says_so_and_shows_only_the_masked_number(): void
    {
        $form = $this->typed()->call('submit')
            ->assertHasNoErrors()
            ->assertNoRedirect()
            ->assertSee('Bank details saved.')
            ->assertSee('XXXXXXXXXX5678')
            ->assertSet('form.account_number', '')
            ->assertSet('form.account_number_confirmation', '')
            ->assertDontSee(self::NUMBER);

        $this->assertStringNotContainsString(self::NUMBER, (string) json_encode($form->snapshot));
        $this->actingAs($this->owner)->get(route('seller.kyc'))->assertOk()->assertDontSee(self::NUMBER);
    }

    public function test_a_corrected_field_loses_its_message_and_the_others_keep_theirs(): void
    {
        $this->typed(['account_number' => '12ab', 'account_number_confirmation' => '', 'ifsc' => 'X'])
            ->call('submit')
            ->assertHasErrors(['form.account_number', 'form.account_number_confirmation', 'form.ifsc'])
            ->set('form.account_number', '5010 0012 345678')
            ->call('recheck')
            ->assertHasNoErrors(['form.account_number'])
            ->assertHasErrors(['form.account_number_confirmation', 'form.ifsc'])
            ->set('form.account_number_confirmation', self::NUMBER)
            ->set('form.ifsc', 'hdfc0001234')
            // Emptied since the save: no new message until the next save.
            ->set('form.bank_name', '')
            ->call('recheck')
            ->assertHasNoErrors();

        $this->assertSame(0, SellerBankAccount::query()->count());
    }

    public function test_the_card_asks_for_the_recheck_when_a_field_changes(): void
    {
        $this->typed()->assertSeeHtml('$wire.recheck()')->assertSeeHtml('autocomplete="off"');
    }

    public function test_password_boxes_cleared_by_a_refused_save_say_so(): void
    {
        $cleared = 'cleared for safety';

        Livewire::actingAs($this->owner)->test(AccountProfileForm::class)
            ->set('form.phone', '123')
            ->set('form.current_password', 'password')
            ->set('form.password', 'new-password')
            ->set('form.password_confirmation', 'new-password')
            ->call('submit')
            ->assertHasErrors(['form.phone'])
            ->assertSet('form.password', '')
            ->assertSet('form.phone', '123')
            ->assertSee($cleared);

        Livewire::actingAs($this->owner)->test(AccountProfileForm::class)
            ->set('form.phone', '123')
            ->call('submit')
            ->assertHasNoErrors(['form.password'])
            ->assertDontSee($cleared);

        $customer = User::factory()->create(['role' => UserRole::Customer, 'password' => 'password']);

        Livewire::actingAs($customer)->test(AccountProfile::class)
            ->call('edit')
            ->set('phone', '123')
            ->set('currentPassword', 'password')
            ->set('password', 'new-password')
            ->set('passwordConfirmation', 'new-password')
            ->call('save')
            ->assertSet('password', '')
            ->assertSee($cleared);

        Livewire::actingAs($customer)->test(AccountSecurity::class)
            ->set('currentPassword', 'wrong')
            ->set('password', 'new-password')
            ->set('passwordConfirmation', 'new-password')
            ->call('changePassword')
            ->assertHasErrors(['currentPassword'])
            ->assertSet('password', '')
            ->assertSee($cleared);
    }

    /** @param  array<string, string>  $over */
    private function typed(array $over = []): Testable
    {
        $form = Livewire::actingAs($this->owner)->test(BankDetailsForm::class);

        foreach ([
            'account_holder' => 'Smoke Kitchen LLP',
            'bank_name' => 'HDFC Bank',
            'account_number' => self::NUMBER,
            'account_number_confirmation' => self::NUMBER,
            'ifsc' => 'HDFC0001234',
            ...$over,
        ] as $key => $value) {
            $form->set("form.{$key}", $value);
        }

        return $form;
    }
}
