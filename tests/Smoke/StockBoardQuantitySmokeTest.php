<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Catalog\SyncItemVariantsAction;
use App\Actions\Catalog\WithdrawListingAction;
use App\Enums\BusinessType;
use App\Enums\ItemStatus;
use App\Enums\StaffPermission;
use App\Models\Item;
use App\Models\ItemChangeRequest;
use App\Repositories\Contracts\ItemRepositoryContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Livewire\Mechanisms\HandleRequests\HandleRequests;
use Modules\Seller\Catalog\Livewire\StockBoard;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\Smoke\Concerns\BuildsSellerStaff;
use Tests\TestCase;

/**
 * Meesho point 2, the quantity box on each row of the Stock & price board:
 * one per variation, its own Save and "Save all changes"; 0 is out of stock
 * and more is in stock; bad numbers, withdrawn rows and another store's rows
 * are refused on their own row; staff need the stock permission.
 *
 *   php artisan test --filter=StockBoardQuantitySmokeTest
 */
final class StockBoardQuantitySmokeTest extends TestCase
{
    use BuildsACustomerBasket, BuildsSellerStaff, RefreshDatabase;

    private Item $rice;

    private Item $shirt;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('stock-qty');
        $this->rice = $this->makePublishedItem('Rice');
        $this->rice->update(['sku' => 'RICE-1', 'stock_qty' => 10]);
        $this->shirt = $this->variable('Cotton shirt', ['Red' => 2, 'Blue' => 3]);
    }

    public function test_quantities_save_per_row_and_all_at_once_including_variations(): void
    {
        [$red, $blue] = $this->variationsOf($this->shirt);
        $board = Livewire::actingAs($this->owner)->test(StockBoard::class)
            ->assertSee('Save all changes')->assertSee('Download stock')->assertSee('Upload stock')
            ->assertSeeHtml('data-stock-qty="'.$red->id.'"')->assertSeeHtml('data-stock-qty="'.$blue->id.'"')
            ->assertSeeHtml('data-stock-qty="'.$this->rice->id.'"')
            // A Variable product's own row carries no stock: it gets no box.
            ->assertDontSeeHtml('data-stock-qty="'.$this->shirt->id.'"');

        $board->call('saveQuantity', $red->id, '7')->assertHasNoErrors();
        $this->assertSame(7, $red->refresh()->stock_qty);
        $this->assertSame('"Cotton shirt (Red)" now has 7 in stock.', $board->get('notice')['text']);

        $board->call('saveQuantities', [['id' => $blue->id, 'qty' => '9'], ['id' => $this->rice->id, 'qty' => '25']])->assertHasNoErrors();
        $this->assertSame([9, 25], [$blue->refresh()->stock_qty, $this->rice->refresh()->stock_qty]);
        $this->assertSame('2 quantities saved.', $board->get('notice')['text']);
        $board->assertSeeHtml('data-was="25"');

        $board->call('saveQuantities', []);
        $this->assertSame('No quantity was changed.', $board->get('notice')['text']);

        // Stock waits for nobody: no change request, still published.
        $this->assertSame(0, ItemChangeRequest::query()->count());
        $this->assertSame(ItemStatus::Published, $this->rice->refresh()->status);
    }

    public function test_zero_is_out_of_stock_and_more_than_zero_is_in_stock(): void
    {
        $items = app(ItemRepositoryContract::class);
        $board = Livewire::actingAs($this->owner)->test(StockBoard::class);

        $board->call('saveQuantity', $this->rice->id, '0');
        $this->rice->refresh();
        $this->assertTrue($this->rice->isSoldOut());
        $this->assertFalse($this->rice->has_stock);
        $this->assertNull($items->findPubliclyListed((int) $this->rice->id));
        $this->assertSame('"Rice" is now out of stock (0 left).', $board->get('notice')['text']);

        // Marked out of stock by the seller earlier: a quantity puts it back on sale.
        $this->rice->update(['is_in_stock' => false]);
        $board->call('saveQuantity', $this->rice->id, '4');
        $this->rice->refresh();
        $this->assertSame(4, $this->rice->stock_qty);
        $this->assertTrue($this->rice->is_in_stock);
        $this->assertNotNull($items->findPubliclyListed((int) $this->rice->id));

        [$red, $blue] = $this->variationsOf($this->shirt);
        $board->call('saveQuantities', [['id' => $red->id, 'qty' => '0'], ['id' => $blue->id, 'qty' => '0']]);
        $this->assertFalse($this->shirt->refresh()->load('variants')->has_stock);
        $board->call('saveQuantity', $blue->id, '1');
        $this->assertTrue($this->shirt->refresh()->load('variants')->has_stock);
    }

    public function test_bad_numbers_are_refused_on_their_own_row(): void
    {
        [$red, $blue] = $this->variationsOf($this->shirt);
        $board = Livewire::actingAs($this->owner)->test(StockBoard::class)->call('saveQuantities', [
            ['id' => $red->id, 'qty' => '-3'],
            ['id' => $blue->id, 'qty' => '2.5'],
            ['id' => $this->rice->id, 'qty' => 'abc'],
        ]);

        $board->assertHasErrors([
            "qty.{$red->id}" => 'The stock quantity cannot be negative.',
            "qty.{$blue->id}" => 'The stock quantity must be a whole number, such as 25.',
            "qty.{$this->rice->id}" => 'The stock quantity must be a whole number, such as 25.',
        ])->assertDispatched('crud-focus-invalid', field: "qty.{$red->id}");
        $this->assertSame('0 saved, 3 not saved. Fix the quantities marked in red.', $board->get('notice')['text']);
        $this->assertSame([2, 3, 10], [$red->refresh()->stock_qty, $blue->refresh()->stock_qty, $this->rice->refresh()->stock_qty]);

        $board->call('saveQuantity', $this->rice->id, '')->assertHasErrors(["qty.{$this->rice->id}" => 'Enter how many you have in stock. Enter 0 if none.']);
        $board->call('saveQuantity', $this->rice->id, '1000001')->assertHasErrors(["qty.{$this->rice->id}" => 'The stock quantity cannot exceed 1,000,000.']);
        $board->assertSeeHtml('is-invalid');

        // Fixing the row clears its message.
        $board->call('saveQuantity', $this->rice->id, '11')->assertHasNoErrors("qty.{$this->rice->id}");
        $this->assertSame(11, $this->rice->refresh()->stock_qty);
    }

    public function test_a_row_withdrawn_by_zooneone_stays_locked(): void
    {
        app(WithdrawListingAction::class)->handle($this->shirt, true, 'Wrong photos on this listing.', $this->marketplaceAdmin);
        [$red] = $this->variationsOf($this->shirt);

        $board = Livewire::actingAs($this->owner)->test(StockBoard::class)->set('filters', [])
            ->assertSee('Locked by ZooneOne')
            ->assertSeeHtml('aria-label="Quantity of Cotton shirt, Red" disabled>');

        $board->call('saveQuantity', $red->id, '8');
        $this->assertSame('Locked by ZooneOne: this item was deactivated, so its stock cannot be changed.', $board->errors()->first("qty.{$red->id}"));
        $this->assertSame(2, $red->refresh()->stock_qty);
        $this->assertTrue((bool) $red->is_stock_blocked);
    }

    public function test_another_stores_row_is_refused(): void
    {
        $theirs = $this->makeRivalItem($this->makeRivalStore('stock-qty'));
        $theirs->update(['stock_qty' => 6]);

        Livewire::actingAs($this->owner)->test(StockBoard::class)
            ->call('saveQuantities', [['id' => $theirs->id, 'qty' => '0']])
            ->assertHasErrors(["qty.{$theirs->id}" => 'That item is not in your catalog.']);

        $this->assertSame(6, $theirs->refresh()->stock_qty);
    }

    public function test_staff_need_the_stock_permission(): void
    {
        $stockStaff = $this->makeStaff([StaffPermission::Stock])->user;
        $snapshot = $this->boardSnapshot($this->actingAs($stockStaff)->get(route('seller.item.stock'))->assertOk());

        $this->actingAs($this->makeStaff([StaffPermission::Orders])->user);
        $this->press($snapshot, 'saveQuantity', [$this->rice->id, '3'])->assertForbidden();
        $this->assertSame(10, $this->rice->refresh()->stock_qty);

        $this->actingAs($stockStaff);
        $this->press($snapshot, 'saveQuantity', [$this->rice->id, '3'])->assertOk();
        $this->assertSame(3, $this->rice->refresh()->stock_qty);
    }

    public function test_a_food_store_keeps_its_board_without_counts(): void
    {
        $this->marketplaceCategory->update(['business_type' => BusinessType::Food->value]);

        $board = Livewire::actingAs($this->owner)->test(StockBoard::class)
            ->assertDontSee('Save all changes')->assertDontSee('Download stock')->assertDontSee('Upload stock')
            ->assertDontSeeHtml('data-stock-qty');

        $this->assertNull($board->call('downloadStock', 'xlsx')->effects['download'] ?? null);
    }

    /** @param  array<string, int>  $stock  label => quantity, one variation each */
    private function variable(string $name, array $stock): Item
    {
        $product = $this->makePublishedItem($name);
        $product->update(['product_type' => 'variable']);

        foreach ($stock as $label => $left) {
            $option = new Item([
                'seller_id' => $product->seller_id, 'category_id' => $product->category_id, 'parent_item_id' => $product->id,
                'name' => $name, 'slug' => $product->slug.'-'.strtolower($label), 'unit_label' => $label, 'sku' => 'SH-'.strtoupper($label),
                'price_paise' => 50000 + $left, 'stock_qty' => $left, 'is_in_stock' => true,
            ]);
            $option->forceFill(['status' => $product->status->value])->save();
        }

        app(SyncItemVariantsAction::class)->handle($product);

        return $product->refresh();
    }

    /** @return list<Item> the variations, cheapest first */
    private function variationsOf(Item $product): array
    {
        return $product->variants()->get()->all();
    }

    private function boardSnapshot(TestResponse $page): string
    {
        $this->assertSame(1, preg_match('/wire:snapshot="([^"]+)"/', (string) $page->getContent(), $match));

        return html_entity_decode($match[1], ENT_QUOTES);
    }

    /** @param  list<mixed>  $params */
    private function press(string $snapshot, string $method, array $params): TestResponse
    {
        return $this->withHeaders(['X-Livewire' => '1'])->postJson(app(HandleRequests::class)->getUpdateUri(), [
            '_token' => csrf_token(),
            'components' => [['snapshot' => $snapshot, 'updates' => (object) [], 'calls' => [['path' => '', 'method' => $method, 'params' => $params]]]],
        ]);
    }
}
