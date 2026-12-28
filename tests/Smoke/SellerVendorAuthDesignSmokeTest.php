<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Models\SellerAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Smoke\Concerns\OpensAStore;
use Tests\TestCase;

/**
 * The client's seller login & registration design: both screens share the
 * partner shell, and registration verifies a code before it writes anything.
 * Signing in is in SellerMobileSignInSmokeTest and SellerEmailSignInSmokeTest.
 */
final class SellerVendorAuthDesignSmokeTest extends TestCase
{
    use OpensAStore, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAVerticalAndAPincode();
    }

    public function test_both_screens_use_the_partner_design_with_linked_tabs(): void
    {
        foreach (['seller.login' => 'Welcome back', 'seller.register' => 'Join the ZOONE ONE partner network'] as $route => $heading) {
            $this->get(route($route))->assertOk()
                ->assertSee('assets/seller-auth/partner.css', false)
                ->assertSee('ZOONE ONE PARTNER NETWORK')
                ->assertSee($heading)
                ->assertSee('Seller Login')
                ->assertDontSeeText('vendor')->assertDontSeeText('Vendor')
                ->assertSee('href="'.route('seller.login').'"', false)
                ->assertSee('href="'.route('seller.register').'"', false)
                ->assertSee('href="'.route('customer.login').'"', false);
        }
    }

    public function test_the_first_submit_opens_the_code_box_and_writes_nothing(): void
    {
        $this->fillTheForm(['otpSent' => false, 'otp' => ''])
            ->assertSee('Create Seller Account')
            ->call('submit')
            ->assertHasNoErrors()
            ->assertSet('otpSent', true)
            ->assertSee('Verify and create account')
            ->assertNoRedirect();

        $this->assertSame(0, SellerAccount::query()->count());
    }

    public function test_a_wrong_code_is_refused_on_its_field(): void
    {
        $form = $this->fillTheForm();
        $form->set('otp', $this->lastCodeSent() === '000000' ? '111111' : '000000')
            ->call('submit')
            ->assertHasErrors('otp')
            ->assertSee('That code is not right. 4 more tries before it stops working.')
            ->assertDispatched('crud-focus-invalid', field: 'otp');

        $this->assertSame(0, SellerAccount::query()->count());
    }

    public function test_the_right_code_creates_the_account(): void
    {
        $this->fillTheForm()->call('submit')->assertHasNoErrors()->assertRedirect(route('seller.status'));

        $this->assertSame(1, SellerAccount::query()->count());
    }

    public function test_a_mobile_number_already_used_by_a_vendor_is_refused(): void
    {
        $this->register(['phone' => '9876500000']);
        auth()->logout();

        $this->fillTheForm(['phone' => '9876500000', 'email' => 'other@example.com'])
            ->call('submit')
            ->assertHasErrors(['phone' => 'unique'])
            ->assertSee('A seller account already uses this mobile number. Sign in instead.');
    }
}
