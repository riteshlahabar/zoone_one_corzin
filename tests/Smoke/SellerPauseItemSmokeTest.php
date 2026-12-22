<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Catalog\PauseOwnItemAction;
use App\Actions\Catalog\PublishOwnItemAction;
use App\Enums\ItemStatus;
use App\Enums\StaffPermission;
use App\Exceptions\PauseRefusedException;
use App\Models\Item;
use App\Models\ItemChangeRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Livewire\Mechanisms\HandleRequests\HandleRequests;
use Modules\Admin\Seller\Livewire\SellerListingDetail;
use Modules\Seller\Catalog\Livewire\ItemList;
use Tests\Smoke\Concerns\BuildsASellerCatalog;
use Tests\Smoke\Concerns\BuildsSellerStaff;
use Tests\Smoke\Concerns\ReadsAnExport;
use Tests\TestCase;

/**
 * The seller's Pause on a product row: its own switch, no approval, scoped to
 * the store, and locked while ZooneOne has deactivated the row, whose own
 * Active / Inactive keeps working exactly as before.
 *
 *   php artisan test --filter=SellerPauseItemSmokeTest
 */
final class SellerPauseItemSmokeTest extends TestCase
{
    use BuildsASellerCatalog, BuildsSellerStaff, ReadsAnExport, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildOrderFixture('smoke-pause');
    }

    public function test_every_product_row_has_the_switch(): void
    {
        $item = $this->makePublishedItem('Paneer pack');

        Livewire::actingAs($this->owner)->test(ItemList::class)
            ->assertSeeHtml('wire:click="togglePause('.$item->id.')"')
            ->assertSee('Active');
    }

    public function test_pause_and_resume_need_no_approval_and_bring_it_back_as_it_was(): void
    {
        $live = $this->makePublishedItem('Live pack');
        $waiting = app(PublishOwnItemAction::class)->handle($this->makeDraftItem('Waiting pack'), $this->owner);
        $requested = $waiting->approval_requested_at;
        $this->assertSame(ItemStatus::PendingReview, $waiting->status);

        $screen = Livewire::actingAs($this->owner)->test(ItemList::class);
        $screen->call('togglePause', $live->id)->call('togglePause', $waiting->id);

        $this->assertTrue($live->refresh()->is_paused);
        $this->assertTrue($waiting->refresh()->is_paused);
        $this->assertSame(ItemStatus::Published, $live->status);
        $this->assertSame(0, ItemChangeRequest::query()->count());
        $screen->assertSee('Published · Paused');

        $screen->call('togglePause', $live->id)->call('togglePause', $waiting->id);

        $this->assertFalse($live->refresh()->is_paused);
        $this->assertSame(ItemStatus::Published, $live->status);
        $this->assertSame(ItemStatus::PendingReview, $waiting->refresh()->status);
        $this->assertEquals($requested, $waiting->approval_requested_at);
        $this->assertSame(0, ItemChangeRequest::query()->count());
        $this->assertTrue($live->isSellable());
    }

    public function test_the_status_filter_and_the_export_know_paused(): void
    {
        $paused = $this->makePublishedItem('Paused pack');
        $this->makePublishedItem('Running pack');
        app(PauseOwnItemAction::class)->handle($paused, true);

        $screen = Livewire::actingAs($this->owner)->test(ItemList::class)
            ->set('filters.status', 'paused')
            ->assertSee('Paused pack')->assertDontSee('Running pack');

        $this->assertStringContainsString('Published · Paused', $this->csvFrom($screen->call('export', 'csv')));

        Livewire::actingAs($this->owner)->test(ItemList::class)
            ->set('filters.status', ItemStatus::Published->value)
            ->assertSee('Paused pack')->assertSee('Running pack');
    }

    public function test_another_stores_item_cannot_be_paused(): void
    {
        $theirs = $this->makeRivalItem($this->makeRivalStore('smoke-pause'));

        Livewire::actingAs($this->owner)->test(ItemList::class)->call('togglePause', $theirs->id);

        $this->assertFalse($theirs->refresh()->is_paused);
    }

    /** The page's area (Products) decides, on the real Livewire endpoint. */
    public function test_only_staff_with_the_products_permission_may_pause(): void
    {
        $item = $this->makePublishedItem('Staff pack');
        $snapshot = $this->snapshotFrom($this->actingAs($this->owner)->get(route('seller.item.index')));

        $this->actingAs($this->makeStaff([StaffPermission::Orders])->user);
        $this->press($snapshot, 'togglePause', [$item->id])->assertForbidden();
        $this->assertFalse($item->refresh()->is_paused);

        $this->actingAs($this->makeStaff([StaffPermission::Products])->user);
        $snapshot = $this->snapshotFrom($this->get(route('seller.item.index')));
        $this->press($snapshot, 'togglePause', [$item->id])->assertOk();
        $this->assertTrue($item->refresh()->is_paused);
    }

    public function test_a_row_zooneone_deactivated_shows_why_and_is_locked(): void
    {
        $item = $this->makePublishedItem('Pulled pack');
        $this->withdraw($item, true);

        Livewire::actingAs($this->owner)->test(ItemList::class)
            ->assertSee('Deactivated by ZooneOne')
            ->assertSee('Photos break the listing rules.')
            ->assertSee('Locked by ZooneOne')
            ->call('togglePause', $item->id);

        $this->assertFalse($item->refresh()->is_paused);
        $this->expectException(PauseRefusedException::class);
        $this->expectExceptionMessage('Only ZooneOne can switch it back on');
        app(PauseOwnItemAction::class)->handle($item, true);
    }

    public function test_the_admins_switch_is_untouched_by_the_sellers_pause(): void
    {
        $item = $this->makePublishedItem('Both pack');
        app(PauseOwnItemAction::class)->handle($item, true);

        $this->withdraw($item, true);
        $this->assertTrue($item->refresh()->is_stock_blocked);
        $this->assertTrue($item->is_paused);

        $this->withdraw($item, false);
        $item->refresh();
        $this->assertFalse($item->is_stock_blocked);
        // Reactivated by ZooneOne, still paused by the shop until it resumes.
        $this->assertTrue($item->is_paused);
        $this->assertFalse($item->isSellable());

        app(PauseOwnItemAction::class)->handle($item, false);
        $this->assertTrue($item->refresh()->isSellable());
        $this->assertSame('Photos break the listing rules.', $item->status_reason);
    }

    private function withdraw(Item $item, bool $withdraw): void
    {
        Livewire::actingAs($this->marketplaceAdmin)
            ->test(SellerListingDetail::class, ['id' => $this->store->id, 'itemId' => $item->id])
            ->set('reason', 'Photos break the listing rules.')
            ->call('withdraw', $withdraw)
            ->assertHasNoErrors();
    }

    private function snapshotFrom(TestResponse $page): string
    {
        $page->assertOk();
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
