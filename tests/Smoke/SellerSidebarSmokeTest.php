<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\OrderStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Seller\Order\Livewire\OrderDetail;
use Tests\Smoke\Concerns\BuildsAnOrder;
use Tests\Smoke\Concerns\ReadsTheSidebar;
use Tests\TestCase;

/**
 * The seller sidebar on screens that have no menu link of their own.
 *
 * Reported 09-12-2026: on /seller/items/{id}/edit the Catalog menu collapsed
 * and nothing was highlighted, and the "Incoming" badge stayed stale after an
 * order was accepted until a full reload.
 *
 *   php artisan test --filter=SellerSidebarSmokeTest
 */
final class SellerSidebarSmokeTest extends TestCase
{
    use BuildsAnOrder, ReadsTheSidebar, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildOrderFixture('smoke-sidebar');
    }

    public function test_the_item_edit_screen_keeps_catalog_open_on_all_items(): void
    {
        $item = $this->makePublishedItem();

        $html = $this->actingAs($this->owner)
            ->get(route('seller.item.edit', ['id' => $item->id]))
            ->assertOk()
            ->getContent();

        $this->assertTrue($this->sidebarMarksActive($html, 'Catalog'));
        $this->assertTrue($this->sidebarMarksActive($html, 'All items'));
        $this->assertFalse($this->sidebarMarksActive($html, 'Add item'));
    }

    public function test_the_order_detail_screen_keeps_orders_open(): void
    {
        $order = $this->makePlacedOrder([[$this->makePublishedItem(), 1]]);

        $html = $this->actingAs($this->owner)
            ->get(route('seller.order.show', ['id' => $order->id]))
            ->assertOk()
            ->getContent();

        $this->assertTrue($this->sidebarMarksActive($html, 'Orders'));
        $this->assertFalse($this->sidebarMarksActive($html, 'Catalog'));
    }

    /** The JS that restores the server's choice is actually loaded. */
    public function test_the_panel_loads_the_sidebar_restore_script(): void
    {
        $this->actingAs($this->owner)
            ->get(route('seller.order.incoming'))
            ->assertOk()
            ->assertSee('assets/js/zooneone-sidebar.js', false);
    }

    /**
     * A move reloads the screen over wire:navigate, so the layout — flash
     * banner and "Incoming" badge — is redrawn with the new count.
     */
    public function test_a_move_reloads_the_screen_so_the_badge_is_current(): void
    {
        $order = $this->makePlacedOrder([[$this->makePublishedItem(), 1]]);

        $this->actingAs($this->owner);
        $this->assertStringContainsString('Incoming 1', $this->incomingLabel());

        Livewire::test(OrderDetail::class, ['id' => $order->id])
            ->call('move', OrderStatus::Accepted->value)
            ->assertRedirect(route('seller.order.show', ['id' => $order->id]));

        $this->assertSame('Incoming', $this->incomingLabel());
    }

    /** The sidebar's Incoming link text, badge included, from a fresh page. */
    private function incomingLabel(): string
    {
        $html = $this->get(route('seller.order.incoming'))->assertOk()->getContent();

        preg_match('/<a[^>]*href="[^"]*\/seller\/orders\/incoming"[^>]*>(.*?)<\/a>/s', $html, $match);

        return trim((string) preg_replace('/\s+/', ' ', strip_tags($match[1] ?? '')));
    }
}
