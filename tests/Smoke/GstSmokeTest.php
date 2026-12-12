<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Order\Data\PlaceOrderData;
use App\Actions\Order\PlaceOrderAction;
use App\Enums\UserRole;
use App\Models\GstRate;
use App\Models\Item;
use App\Models\User;
use App\Support\GstSplit;
use App\Support\GstSupply;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Admin\Gst\Livewire\GstRateForm;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\TestCase;

/**
 * GST, decided 09-12-2026: admin rate list, rate per product (category
 * default), prices GST-inclusive, GST kept per order line, PDF invoice.
 *
 *   php artisan test --testsuite=Smoke --filter=GstSmokeTest
 */
final class GstSmokeTest extends TestCase
{
    use BuildsACustomerBasket, RefreshDatabase;

    private Item $item;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('gst');
        $this->item = $this->makePublishedItem(price: '118');
    }

    private function rate(int $bps): GstRate
    {
        return GstRate::query()->where('rate_bps', $bps)->firstOrFail();
    }

    private function placeOrder(int $quantity = 1)
    {
        return app(PlaceOrderAction::class)->handle(
            PlaceOrderData::delivery($this->addToBasket($this->item, $quantity), $this->makeAddress()),
        );
    }

    public function test_inclusive_split_adds_back_to_the_paisa(): void
    {
        $split = GstSplit::ofInclusive(11800, 1800);
        $this->assertSame([10000, 1800], [$split->taxablePaise, $split->gstPaise]);

        $odd = GstSplit::ofInclusive(9999, 500);
        $this->assertSame(9999, $odd->taxablePaise + $odd->gstPaise);
        $this->assertSame([3, 2], GstSplit::halves(5));
        $this->assertSame(0, GstSplit::ofInclusive(5000, 0)->gstPaise);
    }

    public function test_the_four_current_slabs_are_seeded(): void
    {
        $this->assertSame([0, 500, 1800, 4000], GstRate::query()->orderBy('rate_bps')->pluck('rate_bps')->all());
    }

    public function test_an_order_keeps_the_product_rate_and_gst(): void
    {
        $this->store->account->forceFill(['gstin' => '27ABCDE1234F1Z5'])->save();
        $this->store->forceFill(['state' => 'Maharashtra'])->save();
        $this->item->forceFill(['gst_rate_id' => $this->rate(1800)->id])->save();

        $order = $this->placeOrder(2);
        $line = $order->lines->first();

        $this->assertSame(1800, $line->gst_rate_bps);
        $this->assertSame(20000, $line->taxable_paise);
        $this->assertSame(3600, $line->gst_paise);
        $this->assertSame(3600, $order->gst_total_paise);
        $this->assertSame(23600, $order->items_total_paise, 'GST is inside the price, never added.');
        $this->assertSame('27ABCDE1234F1Z5', $order->seller_gstin);
        $this->assertSame(GstSupply::INTRA, $order->gst_supply);
    }

    public function test_category_default_applies_and_no_gstin_means_no_gst(): void
    {
        $this->category->forceFill(['default_gst_rate_id' => $this->rate(500)->id])->save();

        $this->assertSame(0, $this->placeOrder()->gst_total_paise, 'A store without GSTIN charges no GST.');

        $this->store->account->forceFill(['gstin' => '27ABCDE1234F1Z5'])->save();
        $this->assertSame(500, $this->placeOrder()->lines->first()->gst_rate_bps);
    }

    public function test_invoice_downloads_for_its_owners_only(): void
    {
        $this->store->account->forceFill(['gstin' => '27ABCDE1234F1Z5'])->save();
        $order = $this->placeOrder();

        $this->actingAs($this->customer)->get(route('customer.order.invoice', $order->id))
            ->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs($this->owner)->get(route('seller.order.invoice', $order->id))->assertOk();
        $this->actingAs($this->marketplaceAdmin)->get(route('admin.order.invoice', $order->id))->assertOk();

        $stranger = User::query()->create([
            'name' => 'Stranger', 'email' => 'gst-stranger@zooneone.test', 'password' => 'password',
            'role' => UserRole::Customer, 'is_active' => true,
        ]);
        $this->actingAs($stranger)->get(route('customer.order.invoice', $order->id))->assertNotFound();
        $this->actingAs($this->customer)->get(route('admin.order.invoice', $order->id))->assertForbidden();
    }

    public function test_admin_rate_form_validates_and_saves_basis_points(): void
    {
        Livewire::actingAs($this->marketplaceAdmin)->test(GstRateForm::class)
            ->set('form.name', '')->set('form.percent', '101')
            ->call('submit')->assertHasErrors(['form.name' => 'required', 'form.percent' => 'between']);

        Livewire::actingAs($this->marketplaceAdmin)->test(GstRateForm::class)
            ->set('form.name', 'GST 3% (gold)')->set('form.percent', '3')
            ->call('submit')->assertHasNoErrors();

        $this->assertSame(300, GstRate::query()->where('name', 'GST 3% (gold)')->value('rate_bps'));
    }
}
