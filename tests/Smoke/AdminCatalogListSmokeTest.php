<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Catalog\PublishItemAction;
use App\Enums\ItemStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Admin\Catalog\Livewire\ItemList;
use Tests\Smoke\Concerns\BuildsACatalog;
use Tests\TestCase;

/**
 * Admin menu 5 — the catalog list: authorization, filtering, row selection and
 * the two bulk decisions.
 *
 *   php artisan test --testsuite=Smoke
 */
final class AdminCatalogListSmokeTest extends TestCase
{
    use BuildsACatalog;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildCatalogFixture('catalog-list');
    }

    public function test_the_catalog_list_loads_for_an_admin(): void
    {
        $this->makeItem();

        $this->actingAs($this->admin);

        $this->get(route('admin.item.index'))->assertOk();
    }

    public function test_a_guest_cannot_reach_the_catalog(): void
    {
        $this->get(route('admin.item.index'))->assertRedirect(route('admin.login'));
    }

    public function test_the_list_filters_on_availability_and_status(): void
    {
        $published = app(PublishItemAction::class)->handle($this->makeItem(), $this->admin);
        $draft = $this->makeItem(['name' => 'Egg Biryani']);

        Livewire::actingAs($this->admin)
            ->test(ItemList::class)
            ->set('filters.availability', 'sellable')
            ->assertSee($published->name)
            ->assertDontSee($draft->name)
            ->set('filters.availability', '')
            ->set('filters.status', ItemStatus::Draft->value)
            ->assertSee($draft->name)
            ->assertDontSee($published->name);
    }

    public function test_select_all_ticks_only_the_rows_on_the_page(): void
    {
        $first = $this->makeItem();
        $second = $this->makeItem(['name' => 'Egg Biryani']);

        $screen = Livewire::actingAs($this->admin)
            ->test(ItemList::class)
            ->set('selectPage', true);

        // Order follows the sort, so compare as a set.
        $this->assertEqualsCanonicalizing([$first->id, $second->id], $screen->get('selected'));

        $screen->call('clearSelection')
            ->assertSet('selected', [])
            ->assertSet('selectPage', false);
    }

    public function test_a_bulk_reprice_moves_only_the_ticked_rows(): void
    {
        $ticked = $this->makeItem(['price_rupees' => '100.00']);
        $untouched = $this->makeItem(['name' => 'Egg Biryani', 'price_rupees' => '100.00']);

        Livewire::actingAs($this->admin)
            ->test(ItemList::class)
            ->set('selected', [$ticked->id])
            ->call('bulkAction', 'price')
            ->assertSet('showPricePanel', true)
            ->set('pricePercent', '12.5')
            ->call('applyBulkPrice')
            ->assertHasNoErrors()
            ->assertSet('showPricePanel', false)
            ->assertSet('selected', []);

        $this->assertSame(11250, $ticked->refresh()->price_paise);
        $this->assertSame(10000, $untouched->refresh()->price_paise);
    }

    public function test_a_bulk_reprice_reports_a_nonsense_percentage_on_its_own_field(): void
    {
        $item = $this->makeItem();

        Livewire::actingAs($this->admin)
            ->test(ItemList::class)
            ->set('selected', [$item->id])
            ->call('bulkAction', 'price')
            ->set('pricePercent', '0')
            ->call('applyBulkPrice')
            ->assertHasErrors(['pricePercent' => 'not_in']);

        $this->assertSame(24900, $item->refresh()->price_paise);
    }

    public function test_a_bulk_withdrawal_survives_the_sellers_own_stock_flag(): void
    {
        $item = app(PublishItemAction::class)->handle($this->makeItem(), $this->admin);

        Livewire::actingAs($this->admin)
            ->test(ItemList::class)
            ->set('selected', [$item->id])
            ->call('bulkAction', 'withdraw')
            ->assertSet('selected', []);

        $item->refresh();

        $this->assertTrue($item->is_stock_blocked);
        $this->assertTrue($item->is_in_stock);
        $this->assertSame(ItemStatus::Published, $item->status);
        $this->assertFalse($item->isSellable());

        Livewire::actingAs($this->admin)
            ->test(ItemList::class)
            ->set('selected', [$item->id])
            ->call('bulkAction', 'release');

        $this->assertTrue($item->refresh()->isSellable());
    }

    public function test_a_bulk_action_the_screen_never_declared_is_ignored(): void
    {
        $item = app(PublishItemAction::class)->handle($this->makeItem(), $this->admin);

        Livewire::actingAs($this->admin)
            ->test(ItemList::class)
            ->set('selected', [$item->id])
            ->call('bulkAction', 'delete-everything');

        $this->assertTrue($item->refresh()->isSellable());
    }
}
