<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Coupon\ApplyCouponAction;
use App\Actions\Coupon\Data\CouponData;
use App\Actions\Coupon\DeactivateCouponAction;
use App\Actions\Coupon\ReactivateCouponAction;
use App\Actions\Coupon\SaveCouponAction;
use App\Enums\SellerEvent;
use App\Enums\UserRole;
use App\Models\Coupon;
use App\Models\Item;
use App\Models\User;
use App\Repositories\Contracts\CouponRepositoryContract;
use App\Support\IstDate;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Modules\Admin\Coupon\Livewire\SellerCouponList;
use Modules\Customer\Cart\Livewire\CartPage;
use Modules\Customer\Shell\PendingCoupon;
use Modules\Seller\Marketing\Livewire\CouponForm;
use Modules\Seller\Marketing\Livewire\CouponList;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\Smoke\Concerns\MakesCoupons;
use Tests\Smoke\Concerns\ReadsAnExport;
use Tests\TestCase;

/**
 * Seller Marketing → Coupons, the admin "Seller coupons" list, and the coupon
 * box on the cart: validation messages, store scoping (IDOR), import/export,
 * admin deactivate, and the `?coupon=` store link.
 */
final class SellerCouponScreensSmokeTest extends TestCase
{
    use BuildsACustomerBasket;
    use MakesCoupons;
    use ReadsAnExport;
    use RefreshDatabase;

    private Item $item;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('coupon-screens');
        $this->item = $this->makePublishedItem(price: '200');
    }

    public function test_the_seller_and_admin_screens_load_for_their_owners_only(): void
    {
        $this->actingAs($this->owner);
        $this->get(route('seller.coupon.index'))->assertOk()->assertSee('Coupons');
        $this->get(route('seller.coupon.create'))->assertOk()->assertSee('Coupon Code')->assertDontSee('Applies to');
        $this->get(route('admin.coupon.index'))->assertForbidden();

        $this->actingAs($this->marketplaceAdmin)->get(route('admin.coupon.index'))->assertOk()->assertSee('Seller coupons');
        $this->get(route('admin.coupon.create'))->assertOk()->assertSee('Coupon Code');
    }

    public function test_the_form_validates_each_field_with_its_own_message(): void
    {
        Livewire::actingAs($this->owner)->test(CouponForm::class)
            ->set('form.code', 'ab')
            ->set('form.title', '')
            ->set('form.type', 'percent')
            ->set('form.percent_off', '95')
            ->set('form.max_discount_rupees', '')
            ->set('form.starts_at', '2026-12-20T10:00')
            ->set('form.ends_at', '2026-12-19T10:00')
            ->set('form.per_customer_limit', '0')
            ->call('submit')
            ->assertHasErrors([
                'form.code' => 'regex', 'form.title' => 'required', 'form.percent_off' => 'between',
                'form.max_discount_rupees' => 'required_if', 'form.ends_at' => 'after',
                'form.per_customer_limit' => 'min',
            ])
            ->assertSee('The coupon code must be 4 to 20 capital letters and digits')
            ->assertSee('The end must be after the start.')
            ->assertDispatched('crud-focus-invalid', field: 'code');

        Livewire::actingAs($this->owner)->test(CouponForm::class)
            ->set('form.type', 'flat')->set('form.flat_off_rupees', '')
            ->call('submit')
            ->assertHasErrors(['form.flat_off_rupees' => 'required_if']);
    }

    public function test_a_seller_creates_a_coupon_and_the_code_is_unique_per_store(): void
    {
        $form = fn () => Livewire::actingAs($this->owner)->test(CouponForm::class)
            ->set('form.code', 'flat50')
            ->set('form.title', '₹50 off')
            ->set('form.type', 'flat')
            ->set('form.applies_to', 'products')
            ->set('form.flat_off_rupees', '50')
            ->set('form.min_order_rupees', '299');

        $form()->call('submit')->assertHasNoErrors()->assertRedirect(route('seller.coupon.index'));

        $coupon = Coupon::query()->where('code', 'FLAT50')->firstOrFail();
        $this->assertSame((int) $this->store->id, (int) $coupon->seller_id);
        $this->assertSame(5000, $coupon->flat_off_paise);
        $this->assertSame(29900, $coupon->min_order_paise);
        $this->assertNull($coupon->percent_off);

        $form()->call('submit')->assertHasErrors(['form.code' => 'unique']);

        // Another store may use the same code.
        $rival = $this->makeRivalStore('coupon-screens');
        $this->makeCoupon(['code' => 'FLAT50'], (int) $rival->id);
        $this->assertSame(2, Coupon::query()->where('code', 'FLAT50')->count());
    }

    public function test_a_seller_cannot_see_or_edit_another_stores_coupon(): void
    {
        $rival = $this->makeRivalStore('coupon-screens');
        $theirs = $this->makeCoupon(['code' => 'RIVALONLY'], (int) $rival->id);
        $this->makeCoupon(['code' => 'MINE2024']);

        $this->actingAs($this->owner)->get(route('seller.coupon.edit', $theirs->id))->assertNotFound();

        Livewire::actingAs($this->owner)->test(CouponList::class)
            ->assertSee('MINE2024')
            ->assertDontSee('RIVALONLY')
            ->call('rowAction', 'edit', $theirs->id)
            ->assertNotFound();

        $this->assertNull(app(CouponRepositoryContract::class)->findForSeller((int) $theirs->id, (int) $this->store->id));
    }

    public function test_export_and_import_round_trip_inside_the_store(): void
    {
        $this->makeCoupon(['code' => 'EXPORT01']);
        $csv = $this->csvFrom(Livewire::actingAs($this->owner)->test(CouponList::class)->call('export', 'csv'));
        $this->assertStringContainsString('EXPORT01', $csv);

        $rows = "code,title,type,applies_to,percent_off,max_discount_rupees,flat_off_rupees,min_order_rupees,starts_at,ends_at,usage_limit,per_customer_limit,first_order_only,is_active\n"
            ."import20,Imported,percent,services,20,150,,500,01-12-2026 09:00,31-12-2026 21:00,100,2,yes,yes\n";

        Livewire::actingAs($this->owner)->test(CouponList::class)
            ->set('importFile', UploadedFile::fake()->createWithContent('coupons.csv', $rows))
            ->call('import')
            ->assertSet('importErrors', []);

        $imported = Coupon::query()->where('code', 'IMPORT20')->firstOrFail();
        $this->assertSame((int) $this->store->id, (int) $imported->seller_id);
        $this->assertSame('services', $imported->applies_to->value);
        $this->assertSame(15000, $imported->max_discount_paise);
        $this->assertTrue($imported->first_order_only);
        $this->assertSame('31/12/2026 09:00 PM', IstDate::dateTime($imported->ends_at));
    }

    public function test_admin_deactivates_and_the_seller_cannot_switch_it_back_on(): void
    {
        $coupon = $this->makeCoupon();

        Livewire::actingAs($this->marketplaceAdmin)->test(SellerCouponList::class)
            ->assertSee('SAVE10')
            ->call('rowAction', 'deactivate', $coupon->id);

        $coupon->refresh();
        $this->assertFalse($coupon->is_active);
        $this->assertNotNull($coupon->blocked_at);

        $data = CouponData::fromArray([
            'code' => 'SAVE10', 'title' => 'Back on?', 'type' => 'percent', 'percent_off' => 10,
            'max_discount_rupees' => '100', 'starts_at' => IstDate::now()->format('Y-m-d\TH:i'),
            'ends_at' => IstDate::now()->addDay()->format('Y-m-d\TH:i'), 'per_customer_limit' => 1, 'is_active' => true,
        ]);
        app(SaveCouponAction::class)->handle((int) $this->store->id, $data, $coupon);
        $this->assertFalse($coupon->refresh()->is_active);

        $cart = $this->addToBasket($this->item);
        $this->assertCouponRejected(fn () => app(ApplyCouponAction::class)->handle($cart, 'SAVE10'), 'not active');

        $this->expectException(AuthorizationException::class);
        app(DeactivateCouponAction::class)->handle($coupon, $this->owner);
    }

    public function test_admin_activates_only_a_coupon_admin_deactivated(): void
    {
        $coupon = $this->makeCoupon();
        $list = Livewire::actingAs($this->marketplaceAdmin)->test(SellerCouponList::class)
            ->assertSee('Deactivate this coupon?')->assertDontSee('Activate this coupon?')
            ->call('rowAction', 'deactivate', $coupon->id)
            ->assertSee('Activate this coupon?')->assertDontSee('Deactivate this coupon?')
            ->call('rowAction', 'activate', $coupon->id)->assertSee('SAVE10 is active again.');

        $coupon->refresh();
        $this->assertTrue($coupon->is_active);
        $this->assertNull($coupon->blocked_at);
        $this->assertNull($coupon->blocked_by);
        $this->assertDatabaseHas('seller_account_events', [
            'seller_id' => $this->store->id, 'event' => SellerEvent::CouponReactivated->value, 'actor_user_id' => $this->marketplaceAdmin->id,
        ]);

        // The seller switched it off: theirs to switch on.
        $coupon->update(['is_active' => false]);
        $list->call('rowAction', 'activate', $coupon->id)->assertSee('Only the seller can switch it on.');
        $this->assertFalse($coupon->refresh()->is_active);

        $this->expectException(AuthorizationException::class);
        app(ReactivateCouponAction::class)->handle($coupon, $this->owner);
    }

    public function test_the_cart_box_applies_removes_and_explains(): void
    {
        $this->makeCoupon();
        $cart = $this->addToBasket($this->item, 2);

        $screen = Livewire::actingAs($this->customer)->test(CartPage::class)
            ->assertSee('Available offers')
            ->call('applyCoupon', $cart->id)
            ->assertHasErrors(["couponCodes.{$cart->id}"])
            ->assertSee('Enter a coupon code')
            ->assertDispatched('crud-focus-invalid', field: "couponCodes.{$cart->id}")
            ->set("couponCodes.{$cart->id}", 'WRONG999')
            ->call('applyCoupon', $cart->id)
            ->assertSee('This code is not valid at')
            ->set("couponCodes.{$cart->id}", 'save10')
            ->call('applyCoupon', $cart->id)
            ->assertHasNoErrors()
            ->assertSee('You save ₹40.00')
            ->assertSee('Coupon discount');

        $this->assertNotNull($cart->refresh()->coupon_id);

        $screen->call('removeCoupon', $cart->id);
        $this->assertNull($cart->refresh()->coupon_id);
    }

    public function test_another_customers_cart_id_is_a_404_in_the_coupon_box(): void
    {
        $this->makeCoupon();
        $rivalCart = $this->addToBasket($this->item, 1, $this->makeStranger());
        $this->addToBasket($this->item, 1);

        Livewire::actingAs($this->customer)->test(CartPage::class)
            ->set("couponCodes.{$rivalCart->id}", 'SAVE10')
            ->call('applyCoupon', $rivalCart->id)
            ->assertNotFound();

        $this->assertNull($rivalCart->refresh()->coupon_id);
    }

    public function test_a_store_link_carries_a_code_to_that_stores_basket(): void
    {
        $this->makeCoupon();
        $cart = $this->addToBasket($this->item, 2);

        $this->actingAs($this->customer)
            ->get(route('customer.store', ['id' => $this->store->id, 'coupon' => 'save10']))
            ->assertOk()
            ->assertSessionHas('pending_coupons', [$this->store->id => 'SAVE10']);

        app(PendingCoupon::class)->remember((int) $this->store->id, 'SAVE10');
        Livewire::actingAs($this->customer)->test(CartPage::class)->assertSee('You save');

        $this->assertNotNull($cart->refresh()->coupon_id);
        $this->assertNull(app(PendingCoupon::class)->take((int) $this->store->id), 'Applied once, then forgotten.');
    }

    public function test_offers_for_several_stores_list_only_live_coupons(): void
    {
        $rival = $this->makeRivalStore('coupon-screens');
        $this->makeCoupon(['code' => 'LIVE0001']);
        $this->makeCoupon(['code' => 'LIVE0002'], (int) $rival->id);
        $this->makeCoupon(['code' => 'OFF00001', 'is_active' => false]);
        $this->makeCoupon(['code' => 'OLD00001', 'starts_at' => '2026-01-01T00:00', 'ends_at' => '2026-01-02T00:00']);

        $codes = app(CouponRepositoryContract::class)
            ->liveForSellers([(int) $this->store->id, (int) $rival->id], IstDate::now())
            ->pluck('code')->sort()->values()->all();

        $this->assertSame(['LIVE0001', 'LIVE0002'], $codes);
    }

    private function makeStranger(): User
    {
        return User::query()->create([
            'name' => 'Stranger', 'email' => 'coupon-stranger@zooneone.test', 'password' => 'password',
            'role' => UserRole::Customer, 'is_active' => true,
        ]);
    }
}
