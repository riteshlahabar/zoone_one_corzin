<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\AttributeInputType;
use App\Enums\BusinessType;
use App\Enums\RevenueModel;
use App\Models\CatalogAttribute;
use App\Models\CommissionSlab;
use App\Models\GstRate;
use App\Support\IstDate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Seller\Catalog\Livewire\ItemForm;
use Modules\Seller\Catalog\Livewire\ItemVariants;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\Smoke\Concerns\MakesSubcategories;
use Tests\TestCase;

/**
 * Meesho point 3: "You will receive ₹X" under every price a seller types on
 * the Add/Edit item form, its variations and portions. The fixture's default
 * slab is 10%.
 *
 *   php artisan test --filter=SellerYouWillReceiveSmokeTest
 */
final class SellerYouWillReceiveSmokeTest extends TestCase
{
    use BuildsACustomerBasket, MakesSubcategories, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('receive');
    }

    public function test_a_percent_slab_line_follows_the_price_typed(): void
    {
        $form = Livewire::actingAs($this->owner)->test(ItemForm::class)
            ->set('form.category_id', (string) $this->ownCategory($this->category)->id)
            ->assertDontSee('You will receive')
            ->set('form.price_rupees', '200')
            ->assertSee('You will receive ₹180.00 per unit (₹200.00 price − ₹20.00 ZooneOne commission at 10%)')
            ->assertSee('Delivery fees are paid to you in full.');

        // What the box asks for as the seller types, without drawing the page.
        $this->assertSame('You will receive ₹225.00 per unit (₹250.00 price − ₹25.00 ZooneOne commission at 10%)',
            $form->instance()->receiveLine('250', 'unit')['text']);
        $this->assertFalse($form->instance()->receiveLine('250', 'unit')['warn']);
    }

    public function test_a_flat_fee_and_a_flat_only_slab_are_spelled_out(): void
    {
        $override = $this->override(500, 500);
        $line = $this->addForm()->instance()->receiveLine('100', 'unit');

        $this->assertSame('You will receive ₹90.00 per unit (₹100.00 price − ₹10.00 ZooneOne commission at 5% + ₹5.00 flat fee)', $line['text']);
        $this->assertStringContainsString('The ₹5.00 flat fee is charged once per order line.', $line['note']);

        $override->update(['rate_bps' => 0, 'flat_fee_paise' => 1500]);
        $this->assertSame('You will receive ₹85.00 per unit (₹100.00 price − ₹15.00 ZooneOne commission at ₹15.00 flat fee)',
            $this->addForm()->instance()->receiveLine('100', 'unit')['text']);
    }

    public function test_commission_is_taken_on_the_price_without_its_gst(): void
    {
        $this->store->account->forceFill(['gstin' => '27ABCDE1234F1Z5'])->save();
        $gst = GstRate::query()->where('rate_bps', 1800)->firstOrFail();

        $form = $this->addForm()->set('form.gst_rate_id', (string) $gst->id)->set('form.price_rupees', '118')
            ->assertSee('You will receive ₹108.00 per unit (₹118.00 price − ₹10.00 ZooneOne commission at 10%)')
            ->assertSee('10% is taken on ₹100.00, the price without 18% GST.');

        // No GST rate picked: the category's has none, so the whole price counts.
        $this->assertStringStartsWith('You will receive ₹106.20 per unit', $form->set('form.gst_rate_id', '')->instance()->receiveLine('118', 'unit')['text']);
    }

    public function test_each_variation_price_gets_its_line_on_add_and_on_edit(): void
    {
        $colour = CatalogAttribute::query()->create([
            'category_id' => $this->ownCategory($this->category)->id, 'name' => 'Colour', 'input_type' => AttributeInputType::Dropdown,
            'is_required' => false, 'is_variation' => true, 'sort_order' => 0,
        ]);
        $colour->options()->create(['value' => 'Black', 'sort_order' => 0]);

        $this->addForm()->set('form.product_type', 'variable')
            ->call('addVariantRow')->set('newVariants.0.price_rupees', '300')
            ->call('addVariantRow')->set('newVariants.1.price_rupees', '45.50')
            ->assertSee('You will receive ₹270.00 per unit (₹300.00 price − ₹30.00 ZooneOne commission at 10%)')
            ->assertSee('You will receive ₹40.95 per unit (₹45.50 price − ₹4.55 ZooneOne commission at 10%)');

        $product = $this->makePublishedItem('Tomatoes', '45');
        Livewire::actingAs($this->owner)->test(ItemVariants::class, ['itemId' => $product->id])
            ->call('add')->set('variant.label', '2 kg')->set('variant.price_rupees', '85')
            ->assertSee('You will receive ₹76.50 per unit (₹85.00 price − ₹8.50 ZooneOne commission at 10%)');
    }

    public function test_a_food_seller_sees_it_on_a_dish_and_the_edit_page_shows_the_saved_price(): void
    {
        $this->marketplaceCategory->forceFill(['business_type' => BusinessType::Food->value])->save();

        $this->addForm()->set('form.price_rupees', '120')
            ->assertSee('Portion unit')
            ->assertSee('You will receive ₹108.00 per unit (₹120.00 price − ₹12.00 ZooneOne commission at 10%)');

        $dish = $this->makePublishedItem('Paneer Tikka', '240');
        $this->actingAs($this->owner)->get(route('seller.item.edit', ['id' => $dish->id]))->assertOk()
            ->assertSee('You will receive ₹216.00 per unit (₹240.00 price − ₹24.00 ZooneOne commission at 10%)', false);
    }

    public function test_no_commission_set_shows_the_whole_price(): void
    {
        $this->store->forceFill(['revenue_model' => RevenueModel::SubscriptionOnly->value])->save();
        $this->assertSame('You will receive ₹200.00 (no commission set)', $this->addForm()->instance()->receiveLine('200', 'unit')['text']);

        $this->store->forceFill(['revenue_model' => RevenueModel::CommissionOnly->value])->save();
        CommissionSlab::query()->update(['is_active' => false]);
        $this->assertSame('You will receive ₹200.00 (no commission set)', $this->addForm()->instance()->receiveLine('200', 'unit')['text']);
    }

    public function test_a_commission_as_big_as_the_price_warns_and_never_goes_negative(): void
    {
        $this->override(500, 100000);
        $line = $this->addForm()->instance()->receiveLine('50', 'unit');

        $this->assertTrue($line['warn']);
        $this->assertSame("ZooneOne's commission (₹50.00) takes the whole price, so you would receive ₹0.00. Set a higher price.", $line['text']);
    }

    public function test_no_line_without_a_usable_price(): void
    {
        $form = $this->addForm()->instance();

        foreach (['', 'abc', '-5', '0', '99999999999'] as $price) {
            $this->assertSame('', $form->receiveLine($price, 'unit')['text'], "Price {$price}");
        }
    }

    private function addForm(): mixed
    {
        return Livewire::actingAs($this->owner)->test(ItemForm::class)
            ->set('form.category_id', (string) $this->ownCategory($this->category)->id);
    }

    /** This store's own rate, which comes before every shared slab. */
    private function override(int $rateBps, int $flatFeePaise): CommissionSlab
    {
        return CommissionSlab::query()->create([
            'name' => 'Receive override', 'seller_id' => $this->store->id, 'rate_bps' => $rateBps,
            'flat_fee_paise' => $flatFeePaise, 'effective_from' => IstDate::today(), 'is_active' => true,
        ]);
    }
}
