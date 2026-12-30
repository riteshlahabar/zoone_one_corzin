<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\BusinessType;
use App\Enums\CouponAppliesTo;
use App\Enums\LedgerEntryType;
use App\Models\Coupon;
use App\Support\IstDate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Seller\Marketing\Livewire\CouponForm;
use Modules\Seller\Shell\SellerMenu;
use Modules\Seller\Store\Livewire\StoreProfileForm;
use Modules\Seller\Store\Livewire\StoreStorefrontForm;
use Modules\Seller\Store\Livewire\StoreTimingsForm;
use Tests\Smoke\Concerns\BuildsASellerStore;
use Tests\TestCase;

/**
 * The store settings and money screens ask only what fits the business type:
 * a service store (a salon) has no preparation time, order floor, FSSAI,
 * return policy or order-only statement; saving keeps what it had.
 *
 *   php artisan test --testsuite=Smoke --filter=StoreScreensByTypeSmokeTest
 */
final class StoreScreensByTypeSmokeTest extends TestCase
{
    use BuildsASellerStore, RefreshDatabase;

    public function test_a_service_store_saves_its_storefront_without_a_preparation_time(): void
    {
        $this->buildApprovedStore('type-salon', BusinessType::Service);
        $this->store->forceFill(['prep_minutes' => 40])->save();

        $this->actingAs($this->owner)->get(route('seller.store.storefront'))->assertOk()
            ->assertDontSeeText('Average preparation time');

        Livewire::actingAs($this->owner)->test(StoreStorefrontForm::class)
            ->set('form.description', 'Haircuts and styling.')
            ->call('submit')->assertHasNoErrors();

        $store = $this->store->fresh();
        $this->assertSame('<p>Haircuts and styling.</p>', $store->description);
        $this->assertSame(40, $store->prep_minutes, 'The saved value is kept.');
    }

    public function test_a_food_store_still_gives_its_preparation_time(): void
    {
        $this->buildApprovedStore('type-food-prep', BusinessType::Food);

        Livewire::actingAs($this->owner)->test(StoreStorefrontForm::class)
            ->set('form.prep_minutes', '')
            ->call('submit')->assertHasErrors(['form.prep_minutes' => 'required']);
    }

    public function test_a_service_store_has_no_order_floor_fssai_or_return_policy(): void
    {
        $this->buildApprovedStore('type-salon-forms', BusinessType::Service);
        $this->store->forceFill(['min_order_paise' => 9900, 'fssai' => '12345678901234', 'return_policy' => 'Old policy'])->save();
        $this->actingAs($this->owner);

        $this->get(route('seller.store.timings'))->assertOk()
            ->assertDontSeeText(['Minimum order', 'Order floor'])->assertSeeText('take bookings');
        $this->get(route('seller.store.profile'))->assertOk()
            ->assertDontSeeText(['FSSAI licence', 'Return & replacement policy', 'delivery staff']);

        Livewire::test(StoreTimingsForm::class)->call('submit')->assertHasNoErrors();
        Livewire::test(StoreProfileForm::class)->set('form.store_name', 'Glow Salon')->call('submit')->assertHasNoErrors();

        $store = $this->store->fresh();
        $this->assertSame('Glow Salon', $store->store_name);
        $this->assertSame(9900, (int) $store->min_order_paise);
        $this->assertSame('12345678901234', $store->fssai);
        $this->assertSame('Old policy', $store->return_policy);
    }

    public function test_only_a_food_store_is_asked_for_fssai(): void
    {
        $this->buildApprovedStore('type-shop-fssai', BusinessType::Product);
        $this->store->forceFill(['fssai' => '12345678901234'])->save();
        $this->actingAs($this->owner);

        $this->get(route('seller.store.profile'))->assertOk()
            ->assertDontSeeText('FSSAI licence')->assertSeeText('Return & replacement policy');
        Livewire::test(StoreProfileForm::class)->call('submit')->assertHasNoErrors();
        $this->assertSame('12345678901234', $this->store->fresh()->fssai, 'A saved number is kept.');

        $this->store->category->forceFill(['business_type' => BusinessType::Food->value])->save();
        $this->get(route('seller.store.profile'))->assertOk()->assertSeeText('FSSAI licence');
    }

    public function test_the_customer_store_page_uses_the_store_word(): void
    {
        $this->buildApprovedStore('type-salon-page', BusinessType::Service);

        $this->get(route('customer.store', ['id' => $this->store->id]))->assertOk()
            ->assertSeeHtml('<span>Services</span>')->assertSeeHtml("wire:click=\"showTab('products')\">Services</button>")
            ->assertDontSeeText(['Prep time', 'Minimum order', 'published items'])
            // The empty shelf names services, and a service has no stock.
            ->assertSeeText('This store has no published services at the moment.');
    }

    public function test_wallet_money_in_is_called_an_earning(): void
    {
        $this->assertSame('Earning', LedgerEntryType::OrderEarning->label());
        $this->assertSame('order_earning', LedgerEntryType::OrderEarning->value);
    }

    public function test_a_coupon_covers_what_the_store_sells(): void
    {
        $this->buildApprovedStore('type-salon-coupon', BusinessType::Service);
        $this->actingAs($this->owner);

        $this->get(route('seller.coupon.create'))->assertOk()
            ->assertDontSeeText(['Applies to', 'Products and services'])->assertSeeText('First booking at my store only');

        $start = IstDate::now()->addDay()->startOfHour();
        Livewire::test(CouponForm::class)
            ->set('form.code', 'GLOW20')->set('form.title', '20% off')->set('form.type', 'percent')
            ->set('form.percent_off', '20')->set('form.max_discount_rupees', '100')
            ->set('form.starts_at', IstDate::forInput($start, true))
            ->set('form.ends_at', IstDate::forInput($start->addDays(10), true))
            ->call('submit')->assertHasNoErrors();

        $this->assertSame(CouponAppliesTo::Services, Coupon::query()->where('code', 'GLOW20')->sole()->applies_to);
    }

    public function test_a_service_store_without_orders_has_no_order_statement(): void
    {
        $this->buildApprovedStore('type-salon-money', BusinessType::Service);
        $this->actingAs($this->owner);

        $labels = collect(app(SellerMenu::class)->for($this->store->fresh(), mayTrade: true))
            ->flatMap(fn (array $item): array => array_column($item['children'] ?? [], 'label'));
        $this->assertContains('Summary', $labels);
        $this->assertNotContains('Statements', $labels);

        $this->get(route('seller.payout.index'))->assertOk()
            ->assertSeeText(['Completed bookings, by Indian calendar month', '0 bookings completed'])
            ->assertDontSeeText(['Order-by-order statement', 'orders delivered']);
        $this->get(route('seller.wallet.index'))->assertOk()
            ->assertSeeText('Each completed booking adds one.')->assertDontSeeText('return window');
        $this->get(route('seller.review.index'))->assertOk()->assertDontSeeText('Product orders');
    }
}
