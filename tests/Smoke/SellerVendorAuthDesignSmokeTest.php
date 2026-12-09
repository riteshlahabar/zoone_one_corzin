<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\SuperCategoryType;
use App\Models\Category;
use App\Models\Seller;
use App\Models\SuperCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Modules\Seller\Auth\Livewire\Login;
use Tests\Smoke\Concerns\OpensAStore;
use Tests\TestCase;

/**
 * The client's vendor login & registration design: both screens share the
 * partner shell, login takes email or mobile, and registration verifies a
 * code before it writes anything.
 */
final class SellerVendorAuthDesignSmokeTest extends TestCase
{
    use OpensAStore, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAVerticalAndAPincode();
        RateLimiter::clear('seller-login:anil@example.com|127.0.0.1');
        RateLimiter::clear('seller-login:9876543210|127.0.0.1');
    }

    public function test_both_screens_use_the_partner_design_with_linked_tabs(): void
    {
        foreach (['seller.login' => 'Welcome back', 'seller.register' => 'Join the ZOONE ONE partner network'] as $route => $heading) {
            $this->get(route($route))->assertOk()
                ->assertSee('assets/seller-auth/partner.css', false)
                ->assertSee('ZOONE ONE PARTNER NETWORK')
                ->assertSee($heading)
                ->assertSee('href="'.route('seller.login').'"', false)
                ->assertSee('href="'.route('seller.register').'"', false)
                ->assertSee('href="'.route('customer.login').'"', false);
        }
    }

    public function test_the_first_submit_opens_the_code_box_and_writes_nothing(): void
    {
        $this->fillTheForm(['otpSent' => false, 'otp' => ''])
            ->call('submit')
            ->assertHasNoErrors()
            ->assertSet('otpSent', true)
            ->assertSee('Enter verification code')
            ->assertNoRedirect();

        $this->assertSame(0, Seller::query()->count());
    }

    public function test_a_wrong_code_is_refused_on_its_field(): void
    {
        $this->fillTheForm(['otp' => '000000'])
            ->call('submit')
            ->assertHasErrors('otp')
            ->assertSee('That verification code is not correct.')
            ->assertDispatched('crud-focus-invalid', field: 'otp');

        $this->assertSame(0, Seller::query()->count());
    }

    public function test_the_right_code_creates_the_store(): void
    {
        $this->fillTheForm()->call('submit')->assertHasNoErrors()->assertRedirect(route('seller.status'));

        $this->assertSame(1, Seller::query()->count());
    }

    public function test_a_business_category_is_required_when_the_type_has_some_and_is_saved(): void
    {
        $category = Category::query()->create([
            'super_category_id' => $this->vertical->id, 'name' => 'Grocery', 'slug' => 'grocery',
            'sort_order' => 0, 'is_active' => true,
        ]);

        $this->fillTheForm()->call('submit')
            ->assertHasErrors(['categoryId' => 'required'])
            ->assertSee('Choose your business category.');

        $this->fillTheForm(['categoryId' => $category->id])->call('submit')->assertHasNoErrors();

        $this->assertSame([$category->id], Seller::query()->firstOrFail()->categories()->pluck('categories.id')->all());
    }

    public function test_a_category_from_another_super_category_is_refused(): void
    {
        $other = Category::query()->create([
            'super_category_id' => SuperCategory::forType(SuperCategoryType::Service)->id,
            'name' => 'Cleaning', 'slug' => 'cleaning', 'sort_order' => 0, 'is_active' => true,
        ]);

        $this->fillTheForm(['categoryId' => $other->id])->call('submit')->assertHasErrors('categoryId');

        $this->assertSame(0, Seller::query()->count());
    }

    public function test_a_mobile_number_already_used_by_a_vendor_is_refused(): void
    {
        $this->register(['phone' => '9876500000']);
        auth()->logout();

        $this->fillTheForm(['phone' => '9876500000', 'email' => 'other@example.com'])
            ->call('submit')
            ->assertHasErrors(['phone' => 'unique']);
    }

    public function test_a_vendor_signs_in_with_email_or_mobile(): void
    {
        $this->register(['email' => 'anil@example.com', 'phone' => '9876543210']);
        auth()->logout();

        foreach (['Anil@Example.com', '9876543210', '+91 98765 43210'] as $login) {
            Livewire::test(Login::class)
                ->set('login', $login)
                ->set('password', 'opensesame')
                ->call('submit')
                ->assertHasNoErrors()
                ->assertRedirect(route('seller.dashboard'));

            auth()->logout();
        }
    }

    public function test_a_bad_identifier_or_password_is_refused_on_the_login_field(): void
    {
        $this->register(['email' => 'anil@example.com']);
        auth()->logout();

        Livewire::test(Login::class)->set('login', 'not-an-id')->set('password', 'x')->call('submit')
            ->assertHasErrors('login')
            ->assertSee('Enter a valid email address or a 10-digit mobile number.');

        Livewire::test(Login::class)->set('login', 'anil@example.com')->set('password', 'wrong-pass')->call('submit')
            ->assertHasErrors('login')
            ->assertSee('Those credentials do not match our records.')
            ->assertDispatched('crud-focus-invalid', field: 'login');

        Livewire::test(Login::class)->call('submit')
            ->assertHasErrors(['login' => 'required', 'password' => 'required']);
    }

    public function test_a_customer_with_the_same_mobile_cannot_open_the_vendor_panel(): void
    {
        User::query()->create([
            'name' => 'Customer', 'email' => 'cust@example.com', 'phone' => '9811111111',
            'password' => 'opensesame', 'role' => 'customer', 'is_active' => true,
        ]);

        Livewire::test(Login::class)->set('login', '9811111111')->set('password', 'opensesame')->call('submit')
            ->assertHasErrors('login');

        $this->assertGuest();
    }
}
