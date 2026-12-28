<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Catalog\SyncItemVariantsAction;
use App\Actions\Catalog\ToggleStockAction;
use App\Actions\Engagement\SaveToWishlistAction;
use App\Models\Item;
use App\Repositories\Contracts\ItemRepositoryContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Admin\Seller\Livewire\SellerListings;
use Modules\Admin\Vendor\Livewire\VendorListings;
use Modules\Seller\Catalog\Livewire\ItemList;
use Modules\Seller\Catalog\Livewire\StockBoard;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\TestCase;

/**
 * A listing sold through variations or portions shows their stock in both
 * panels, by the rule customers buy under.
 *
 *   php artisan test --filter=PanelStockSmokeTest
 */
final class PanelStockSmokeTest extends TestCase
{
    use BuildsACustomerBasket, RefreshDatabase;

    private Item $shirt;

    private Item $meal;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('panel-stock');
        $this->shirt = $this->variable('Cotton shirt', [2, 3]);
        $this->meal = $this->variable('Veg thali', [null, null]);
    }

    public function test_the_seller_lists_show_the_stock_of_the_options(): void
    {
        foreach ([ItemList::class, StockBoard::class] as $screen) {
            $rows = $this->rows(Livewire::actingAs($this->owner)->test($screen));

            $this->assertSame(5, $rows[$this->shirt->id]->stock_total, $screen);
            $this->assertTrue($rows[$this->shirt->id]->has_stock, $screen);
            $this->assertNull($rows[$this->meal->id]->stock_total, 'Portions are not counted.');
            $this->assertTrue($rows[$this->meal->id]->has_stock, $screen);
        }

        Livewire::actingAs($this->owner)->test(StockBoard::class)
            ->assertSee('On sale')->assertDontSeeHtml('badge-light-warning">');
    }

    public function test_the_admin_lists_agree_with_the_storefront(): void
    {
        $this->assertNotNull(app(ItemRepositoryContract::class)->findPubliclyListed((int) $this->shirt->id));

        $vendor = Livewire::actingAs($this->marketplaceAdmin)->test(VendorListings::class, ['id' => $this->store->seller_account_id]);
        $vendor->assertSee('Cotton shirt')->assertSee('On sale')->assertDontSee('Out of stock');
        $this->assertSame([], array_keys($this->rows($vendor->set('filters.availability', 'off'))));

        $store = Livewire::actingAs($this->marketplaceAdmin)->test(SellerListings::class, ['id' => $this->store->id]);
        $this->assertTrue($this->rows($store)[$this->shirt->id]->has_stock);
        $this->assertSame([], array_keys($this->rows($store->set('filters.availability', 'out'))));

        $this->get(route('admin.seller.listing', ['id' => $this->store->id, 'itemId' => $this->shirt->id]))
            ->assertOk()->assertSee('On sale now.')->assertDontSee('Not on sale');
    }

    public function test_sold_out_options_show_as_out_of_stock_everywhere(): void
    {
        $this->shirt->variants()->get()->each->update(['stock_qty' => 0]);

        $list = Livewire::actingAs($this->owner)->test(ItemList::class)->set('filters.availability', 'out');
        $this->assertSame([$this->shirt->id], array_keys($this->rows($list)));
        $this->assertSame(0, $this->rows($list)[$this->shirt->id]->stock_total);

        $board = Livewire::actingAs($this->owner)->test(StockBoard::class)->set('filters.has_stock', '0');
        $this->assertSame([$this->shirt->id], array_keys($this->rows($board)));
        $board->assertSee('Out of stock');
        $this->assertSame([$this->meal->id], array_keys($this->rows($board->set('filters.has_stock', '1'))));
    }

    public function test_the_stock_columns_sort_by_the_options(): void
    {
        $few = $this->variable('Linen shirt', [1]);
        $plain = $this->makePublishedItem('Plain tee');
        $plain->update(['stock_qty' => 3]);

        $list = Livewire::actingAs($this->owner)->test(ItemList::class)->call('sortBy', 'stock_total');
        $counted = array_values(array_diff(array_keys($this->rows($list)), [$this->meal->id]));
        $this->assertSame([$few->id, $plain->id, $this->shirt->id], $counted);

        $few->variants()->update(['stock_qty' => 0]);
        $this->assertSame($few->id, array_key_first($this->rows($list->call('sortBy', 'has_stock'))));
    }

    /** The switch used to flip only the product's own flag, which no customer buys. */
    public function test_marking_a_variable_product_out_of_stock_really_stops_it(): void
    {
        $list = Livewire::actingAs($this->owner)->test(ItemList::class)->call('rowAction', 'stock', $this->shirt->id);

        $this->assertFalse($this->rows($list)[$this->shirt->id]->has_stock);
        $this->assertNull(app(ItemRepositoryContract::class)->findPubliclyListed((int) $this->shirt->id));

        app(ToggleStockAction::class)->handle($this->shirt->refresh());
        $this->assertNotNull(app(ItemRepositoryContract::class)->findPubliclyListed((int) $this->shirt->id));
    }

    public function test_the_wishlist_agrees_too(): void
    {
        app(SaveToWishlistAction::class)->handle($this->customer, $this->shirt);

        $this->actingAs($this->customer)->get(route('customer.account.wishlist'))
            ->assertOk()->assertSee('Cotton shirt')->assertSee('Choose Option')->assertDontSee('UNAVAILABLE');
    }

    public function test_the_low_stock_card_lists_options_not_the_empty_product_row(): void
    {
        $low = app(ItemRepositoryContract::class)->lowStockForSeller((int) $this->store->id, 2, 10);

        $this->assertSame([$this->shirt->variants()->where('stock_qty', 2)->value('id')], $low->pluck('id')->all());
    }

    /** The exported file goes back in through the import, so each row keeps its own count. */
    public function test_the_export_keeps_each_rows_own_stock(): void
    {
        $plain = $this->makePublishedItem('Rice');
        $plain->update(['stock_qty' => 10]);
        $half = $plain->replicate()->fill(['parent_item_id' => $plain->id, 'slug' => 'rice-half', 'unit_label' => 'Half', 'stock_qty' => 4]);
        $half->save();

        $this->assertSame(14, $plain->refresh()->stock_total);
        $columns = Livewire::actingAs($this->owner)->test(ItemList::class)->viewData('config')->exportColumns();
        $qty = array_values(array_filter($columns, fn ($column) => $column->label === 'Stock quantity'));

        $this->assertCount(1, $qty);
        $this->assertSame('10', $qty[0]->display($plain));
        $this->assertSame('4', $qty[0]->display($half->refresh()));
    }

    public function test_more_products_do_not_mean_more_queries(): void
    {
        $count = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            Livewire::actingAs($this->owner)->test(StockBoard::class);

            return count(DB::getQueryLog());
        };
        $count();
        $before = $count();

        foreach (range(1, 6) as $i) {
            $this->variable("Shirt {$i}", [1, 2]);
        }

        $this->assertSame($before, $count());
    }

    /** @param  list<int|null>  $stock  one option per entry */
    private function variable(string $name, array $stock): Item
    {
        $product = $this->makePublishedItem($name);
        $product->update(['product_type' => 'variable']);

        foreach ($stock as $i => $left) {
            $option = new Item([
                'seller_id' => $product->seller_id, 'category_id' => $product->category_id, 'parent_item_id' => $product->id,
                'name' => $name, 'slug' => "{$product->slug}-{$i}", 'unit_label' => "Option {$i}",
                'price_paise' => 10000 + $i, 'stock_qty' => $left, 'is_in_stock' => true,
            ]);
            $option->forceFill(['status' => $product->status->value])->save();
        }

        app(SyncItemVariantsAction::class)->handle($product);

        return $product->refresh();
    }

    /** @return array<int, Item> */
    private function rows(Testable $table): array
    {
        return collect($table->viewData('rows')->items())->keyBy('id')->all();
    }
}
