<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Catalog\Data\VariantData;
use App\Actions\Catalog\SaveItemVariantAction;
use App\Actions\Order\Data\PlaceOrderData;
use App\Actions\Order\PlaceOrderAction;
use App\Models\CartLine;
use App\Models\Item;
use App\Repositories\Contracts\ItemRepositoryContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Customer\Catalog\Livewire\ItemDetail;
use Modules\Seller\Catalog\Livewire\ItemForm;
use Modules\Seller\Catalog\Livewire\ItemVariants;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\Smoke\Concerns\MakesSubcategories;
use Tests\TestCase;

/**
 * Variants (other sizes / packs of one product), seller-written
 * specifications and the returns policy on the product page.
 *
 *   php artisan test --testsuite=Smoke
 */
final class ItemVariantSmokeTest extends TestCase
{
    use BuildsACustomerBasket;
    use MakesSubcategories;
    use RefreshDatabase;

    private Item $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('variant');
        $this->product = $this->makePublishedItem('Tomatoes', '45');
        $this->product->forceFill(['stock_qty' => 10, 'unit_label' => '1 kg'])->save();
    }

    public function test_a_seller_adds_a_variant_from_the_edit_page(): void
    {
        Livewire::actingAs($this->owner)
            ->test(ItemVariants::class, ['itemId' => $this->product->id])
            ->call('add')
            ->set('variant.label', '2 kg')
            ->set('variant.price_rupees', '85')
            ->set('variant.stock_qty', '4')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('2 kg')->assertSee('New, waiting for approval');

        $this->assertSame(0, $this->product->variants()->count(), 'Not for sale before approval.');
        $this->approveProduct($this->product);
        $variant = $this->product->variants()->firstOrFail();

        $this->assertSame('Tomatoes', $variant->name);
        $this->assertSame(8500, $variant->price_paise);
        $this->assertSame(4, $variant->stock_qty);
        $this->assertTrue($variant->status->canSell());
        $this->assertSame((int) $this->store->id, (int) $variant->seller_id);
    }

    public function test_a_variant_needs_a_label_price_and_quantity(): void
    {
        Livewire::actingAs($this->owner)
            ->test(ItemVariants::class, ['itemId' => $this->product->id])
            ->call('add')
            ->call('save')
            ->assertHasErrors(['variant.label', 'variant.price_rupees', 'variant.stock_qty'])
            ->assertDispatched('crud-focus-invalid', field: 'variant-label');

        $this->assertSame(0, $this->product->variants()->count());
    }

    /** IDOR: another store's product and another product's variant are unreachable. */
    public function test_another_stores_product_and_variants_are_unreachable(): void
    {
        $rival = $this->makeRivalStore('variant');
        $theirs = $this->makeRivalItem($rival);
        $theirVariant = $this->variant($theirs, '5 kg', '200', 3);

        $this->actingAs($this->owner)
            ->get(route('seller.item.edit', ['id' => $theirs->id]))
            ->assertNotFound();

        Livewire::actingAs($this->owner)
            ->test(ItemVariants::class, ['itemId' => $this->product->id])
            ->call('edit', $theirVariant->id)
            ->assertSet('editingId', null)
            ->call('delete', $theirVariant->id);

        $this->assertTrue(Item::query()->whereKey($theirVariant->id)->exists());
    }

    public function test_the_customer_chooses_a_variant_and_it_goes_in_the_basket(): void
    {
        $twoKg = $this->variant($this->product, '2 kg', '85', 4);

        Livewire::actingAs($this->customer)
            ->test(ItemDetail::class, ['id' => $this->product->id])
            ->assertSee('Choose an option')
            ->call('chooseOption', $twoKg->id)
            ->assertSee('₹85.00')
            ->call('addToCart')
            ->assertSee('Tomatoes (2 kg) is in your basket.');

        $this->assertSame([(int) $twoKg->id], CartLine::query()->pluck('item_id')->map(fn ($id) => (int) $id)->all());
    }

    /** An id that is not one of this product's options is ignored, not trusted. */
    public function test_a_foreign_option_id_falls_back_to_the_product(): void
    {
        $other = $this->makePublishedItem('Onions', '30');

        Livewire::actingAs($this->customer)
            ->test(ItemDetail::class, ['id' => $this->product->id])
            ->call('chooseOption', $other->id)
            ->call('addToCart');

        $this->assertSame([(int) $this->product->id], CartLine::query()->pluck('item_id')->map(fn ($id) => (int) $id)->all());
    }

    public function test_ordering_a_variant_takes_its_own_stock(): void
    {
        $twoKg = $this->variant($this->product, '2 kg', '85', 4);

        app(PlaceOrderAction::class)->handle(
            PlaceOrderData::delivery($this->addToBasket($twoKg, 3), $this->makeAddress()),
        );

        $this->assertSame(1, $twoKg->refresh()->stock_qty);
        $this->assertSame(10, $this->product->refresh()->stock_qty);
    }

    /** Main size sold out, another size in stock: still listed, priced from the cheapest. */
    public function test_a_product_stays_listed_while_any_option_is_in_stock(): void
    {
        $this->variant($this->product, '500 g', '25', 6);
        $this->product->forceFill(['stock_qty' => 0])->save();

        $listed = app(ItemRepositoryContract::class)->findPubliclyListed((int) $this->product->id);

        $this->assertNotNull($listed);
        $this->assertSame('From ₹25.00', $listed->listingPriceLabel());
    }

    public function test_a_takedown_of_the_product_stops_its_variants(): void
    {
        $twoKg = $this->variant($this->product, '2 kg', '85', 4);
        $this->product->forceFill(['is_stock_blocked' => true])->save();

        $this->assertFalse($twoKg->refresh()->isSellable());
    }

    public function test_specifications_and_return_policy_reach_the_product_page(): void
    {
        $this->store->forceFill(['return_policy' => 'Store wide: replace damaged goods at delivery.'])->save();

        Livewire::actingAs($this->owner)
            ->test(ItemForm::class, ['id' => $this->product->id])
            ->set('form.category_id', (string) $this->ownCategory($this->category)->id)
            ->set('form.specifications', '<p onclick="x()"><strong>Origin:</strong> Nashik</p><script>alert(1)</script><ul><li>Grade A</li></ul>')
            ->call('submit')
            ->assertHasNoErrors();

        $this->approveProduct($this->product);
        $this->assertSame(
            ['html' => '<p><strong>Origin:</strong> Nashik</p><ul><li>Grade A</li></ul>'],
            $this->product->refresh()->specifications,
        );

        Livewire::test(ItemDetail::class, ['id' => $this->product->id])
            ->call('selectTab', 'specifications')
            ->assertSeeHtml('<strong>Origin:</strong> Nashik')
            ->call('selectTab', 'delivery')
            ->assertSee('Store wide: replace damaged goods at delivery.');

        $this->product->forceFill(['return_policy' => 'Not returnable — perishable'])->save();

        Livewire::test(ItemDetail::class, ['id' => $this->product->id])
            ->call('selectTab', 'delivery')
            ->assertSee('Not returnable — perishable')
            ->assertDontSee('Store wide');
    }

    public function test_older_specification_rows_still_show_and_open_as_text(): void
    {
        $this->product->forceFill(['specifications' => [['label' => 'Pack', 'value' => '1 < 2 kg']]])->save();

        Livewire::test(ItemDetail::class, ['id' => $this->product->id])
            ->call('selectTab', 'specifications')
            ->assertSeeHtml('<b>Pack</b><span>1 &lt; 2 kg</span>');

        Livewire::actingAs($this->owner)
            ->test(ItemForm::class, ['id' => $this->product->id])
            ->assertSet('form.specifications', '<p><strong>Pack:</strong> 1 &lt; 2 kg</p>');
    }

    public function test_specifications_that_are_too_long_are_reported_on_their_field(): void
    {
        Livewire::actingAs($this->owner)
            ->test(ItemForm::class, ['id' => $this->product->id])
            ->set('form.specifications', '<p>'.str_repeat('a', 5001).'</p>')
            ->call('submit')
            ->assertHasErrors(['form.specifications']);
    }

    private function variant(Item $product, string $label, string $price, int $qty): Item
    {
        return app(SaveItemVariantAction::class)->handle($product, VariantData::fromArray([
            'label' => $label, 'price_rupees' => $price, 'stock_qty' => $qty,
        ]));
    }
}
