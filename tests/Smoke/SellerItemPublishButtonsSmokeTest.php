<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Catalog\Data\ItemData;
use App\Actions\Catalog\UpsertItemAction;
use App\Actions\Subscription\Data\SubscriptionPlanData;
use App\Actions\Subscription\SaveSubscriptionPlanAction;
use App\Enums\ItemStatus;
use App\Enums\SellerStatus;
use App\Models\Item;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Seller\Catalog\Livewire\ItemList;
use Tests\Smoke\Concerns\BuildsASellerCatalog;
use Tests\TestCase;

/**
 * The Publish / Unpublish buttons on the seller's own lists: per-row label
 * and colour, single and bulk, the no-plan popup, and the refusals — a
 * rival's id, a ZooneOne takedown or withdrawal, a store not approved.
 *
 *   php artisan test --testsuite=Smoke --filter=SellerItemPublishButtonsSmokeTest
 */
final class SellerItemPublishButtonsSmokeTest extends TestCase
{
    use BuildsASellerCatalog, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildOrderFixture('smoke-publish-buttons');
    }

    public function test_each_row_shows_publish_or_unpublish_by_status(): void
    {
        $draft = $this->makeDraftItem('Draft loaf');
        $live = $this->makePublishedItem('Live loaf');

        Livewire::actingAs($this->owner)->test(ItemList::class)
            ->assertSeeHtml('wire:click="publishItem('.$draft->id.')"')
            ->assertSeeHtml('wire:click="unpublishItem('.$live->id.')"')
            ->assertDontSeeHtml('wire:click="publishItem('.$live->id.')"')
            ->assertSeeHtml('btn btn-success btn-xs')
            ->assertSeeHtml('btn btn-outline-warning btn-xs')
            // The bulk bar appears once a row is ticked.
            ->set('selected', [(string) $draft->id])
            ->assertSee('Publish selected')
            ->assertSee('Unpublish selected')
            ->assertSeeHtml('btn btn-outline-warning btn-sm')
            ->assertDontSee('Publish drafts');
    }

    public function test_row_publish_and_unpublish_move_one_item_and_its_variants(): void
    {
        $item = $this->makeDraftItem('Bread');
        $variant = $this->variantOf($item);

        $list = Livewire::actingAs($this->owner)->test(ItemList::class);

        $list->call('publishItem', $item->id)->assertSet('showPlanPopup', false);
        $this->assertSame(ItemStatus::Published, $item->refresh()->status);
        $this->assertSame(ItemStatus::Published, $variant->refresh()->status);

        $stock = $item->stock_qty;
        $list->call('unpublishItem', $item->id);
        $this->assertSame(ItemStatus::Draft, $item->refresh()->status);
        $this->assertSame(ItemStatus::Draft, $variant->refresh()->status);
        $this->assertSame($stock, $item->stock_qty);
        $this->assertTrue((bool) $item->is_in_stock);
    }

    public function test_bulk_publish_and_unpublish_selected(): void
    {
        $a = $this->makeDraftItem('Bun A');
        $b = $this->makeDraftItem('Bun B');
        $ids = [(string) $a->id, (string) $b->id];

        Livewire::actingAs($this->owner)->test(ItemList::class)
            ->set('selected', $ids)->call('bulkAction', 'publish');
        $this->assertSame(ItemStatus::Published, $a->refresh()->status);
        $this->assertSame(ItemStatus::Published, $b->refresh()->status);

        Livewire::actingAs($this->owner)->test(ItemList::class)
            ->set('selected', $ids)->call('bulkAction', 'unpublish');
        $this->assertSame(ItemStatus::Draft, $a->refresh()->status);
        $this->assertSame(ItemStatus::Draft, $b->refresh()->status);
    }

    public function test_without_a_plan_publish_opens_the_popup_and_publishes_nothing(): void
    {
        $this->plan('Starter');
        $draft = $this->makeDraftItem('Waiting loaf');

        Livewire::actingAs($this->owner)->test(ItemList::class)
            ->call('publishItem', $draft->id)
            ->assertSet('showPlanPopup', true)
            ->assertNoRedirect()
            ->assertSee('Subscription required')
            ->assertSee('Starter')
            ->assertSee('Choose plan')
            ->call('closePlanPopup')
            ->assertSet('showPlanPopup', false)
            ->set('selected', [(string) $draft->id])
            ->call('bulkAction', 'publish')
            ->assertSet('showPlanPopup', true);

        $this->assertSame(ItemStatus::Draft, $draft->refresh()->status);
    }

    public function test_unpublish_works_without_a_plan(): void
    {
        $live = $this->makePublishedItem('Live without plan');
        $this->plan('Starter');

        Livewire::actingAs($this->owner)->test(ItemList::class)
            ->call('unpublishItem', $live->id)
            ->assertSet('showPlanPopup', false);

        $this->assertSame(ItemStatus::Draft, $live->refresh()->status);
    }

    public function test_another_stores_item_is_refused(): void
    {
        $theirs = app(UpsertItemAction::class)->handle(ItemData::fromArray([
            'seller_id' => $this->makeRivalStore('smoke-publish-buttons')->id,
            'category_id' => $this->category->id,
            'name' => 'Their loaf', 'unit_label' => '1 kg', 'price_rupees' => '90',
        ]));
        $theirLive = $this->makePublishedItem('Mine live');
        $theirLive->forceFill(['seller_id' => $theirs->seller_id])->save();

        Livewire::actingAs($this->owner)->test(ItemList::class)
            ->call('publishItem', $theirs->id)
            ->call('unpublishItem', $theirLive->id)
            ->set('selected', [(string) $theirs->id])->call('bulkAction', 'publish')
            ->set('selected', [(string) $theirLive->id])->call('bulkAction', 'unpublish');

        $this->assertSame(ItemStatus::Draft, $theirs->refresh()->status);
        $this->assertSame(ItemStatus::Published, $theirLive->refresh()->status);
    }

    public function test_withdrawn_items_and_unapproved_stores_are_refused_but_old_rejections_republish(): void
    {
        // Rejected under the old admin review (removed 12-12-2026): the seller may publish it again.
        $down = $this->makePublishedItem('Taken down');
        $down->forceFill(['status' => ItemStatus::Rejected, 'status_reason' => 'Wrong photo'])->save();
        $withdrawn = $this->makeDraftItem('Withdrawn');
        $withdrawn->forceFill(['is_stock_blocked' => true])->save();

        Livewire::actingAs($this->owner)->test(ItemList::class)
            ->assertDontSee('Taken down by ZooneOne')
            ->assertSee('Withdrawn from sale by ZooneOne.')
            ->call('publishItem', $down->id)
            ->call('publishItem', $withdrawn->id);

        $this->assertSame(ItemStatus::Published, $down->refresh()->status);
        $this->assertSame(ItemStatus::Draft, $withdrawn->refresh()->status);

        $draft = $this->makeDraftItem('Unapproved');
        $this->store->forceFill(['status' => SellerStatus::Suspended->value])->save();

        Livewire::actingAs($this->owner)->test(ItemList::class)->call('publishItem', $draft->id);
        $this->assertSame(ItemStatus::Draft, $draft->refresh()->status);
    }

    private function plan(string $name): void
    {
        app(SaveSubscriptionPlanAction::class)->handle(SubscriptionPlanData::fromArray([
            'name' => $name, 'price_rupees' => '499', 'duration_days' => 30, 'is_active' => true,
        ]));
    }

    private function variantOf(Item $product): Item
    {
        return Item::query()->create([
            'seller_id' => $product->seller_id, 'category_id' => $product->category_id,
            'kind' => 'product', 'parent_item_id' => $product->id, 'name' => $product->name,
            'slug' => $product->slug.'-2kg', 'unit_label' => '2 kg', 'price_paise' => 20000,
            'is_in_stock' => true,
        ]);
    }
}
