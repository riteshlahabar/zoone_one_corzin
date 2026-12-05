<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\ItemStatus;
use App\Models\Item;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Admin\Catalog\Livewire\ItemList;
use Modules\Admin\Catalog\Livewire\ItemModeration;
use Tests\Smoke\Concerns\BuildsACatalog;
use Tests\TestCase;

/**
 * Admin menu 5 — the moderation screen, plus the list's import and export.
 *
 *   php artisan test --testsuite=Smoke
 */
final class AdminCatalogModerationSmokeTest extends TestCase
{
    use BuildsACatalog;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildCatalogFixture('catalog-moderation');
    }

    public function test_the_moderation_screen_loads_for_an_admin(): void
    {
        $item = $this->makeItem();

        $this->actingAs($this->admin);

        $this->get(route('admin.item.moderate', ['id' => $item->id]))->assertOk();
    }

    public function test_a_guest_cannot_reach_the_moderation_screen(): void
    {
        $item = $this->makeItem();

        $this->get(route('admin.item.moderate', ['id' => $item->id]))
            ->assertRedirect(route('admin.login'));
    }

    public function test_an_unknown_item_is_a_404_not_a_blank_screen(): void
    {
        $this->actingAs($this->admin);

        $this->get(route('admin.item.moderate', ['id' => 9999]))->assertNotFound();
    }

    public function test_moderation_publishes_rejects_and_withdraws(): void
    {
        $item = $this->makeItem();

        $screen = Livewire::actingAs($this->admin)
            ->test(ItemModeration::class, ['id' => $item->id])
            ->call('publish');

        $this->assertSame(ItemStatus::Published, $item->refresh()->status);

        $screen->call('toggleWithdrawn');
        $this->assertTrue($item->refresh()->is_stock_blocked);

        $screen->call('toggleWithdrawn');
        $this->assertFalse($item->refresh()->is_stock_blocked);

        // A rejection without a usable reason is refused on the reason field.
        $screen->call('askForReason')
            ->set('reason', 'too bad')
            ->call('reject')
            ->assertHasErrors(['reason' => 'min']);

        $this->assertSame(ItemStatus::Published, $item->refresh()->status);

        $screen->set('reason', 'No FSSAI licence on file for this store.')
            ->call('reject')
            ->assertHasNoErrors();

        $item->refresh();

        $this->assertSame(ItemStatus::Rejected, $item->status);
        $this->assertSame('No FSSAI licence on file for this store.', $item->status_reason);
        $this->assertSame($this->admin->id, $item->status_changed_by);
    }

    public function test_the_catalog_exports_what_the_table_shows(): void
    {
        $this->makeItem(['price_rupees' => '249.50']);

        $csv = $this->csvFrom(
            Livewire::actingAs($this->admin)->test(ItemList::class)->call('export', 'csv')
        );

        $this->assertStringContainsString('Biryani Family Pack', $csv);
        $this->assertStringContainsString('Screens Kitchen', $csv);
        $this->assertStringContainsString("\u{20B9}249.50", $csv);
    }

    public function test_an_import_creates_rows_and_a_re_import_updates_them(): void
    {
        Livewire::actingAs($this->admin)
            ->test(ItemList::class)
            ->set('importFile', $this->importFile([
                ['screens-kitchen', 'biryani', 'Mutton Biryani', '', 'MB1', '1 kg', '399.00', 'yes'],
            ]))
            ->call('import')
            ->assertSet('importErrors', []);

        $item = Item::query()->where('slug', 'mutton-biryani')->firstOrFail();

        $this->assertSame(39900, $item->price_paise);
        $this->assertSame(ItemStatus::Draft, $item->status);
        $this->assertSame($this->seller->id, $item->seller_id);

        // The same slug in the same store is an update, not a duplicate.
        Livewire::actingAs($this->admin)
            ->test(ItemList::class)
            ->set('importFile', $this->importFile([
                ['screens-kitchen', 'biryani', 'Mutton Biryani', '', 'MB1', '1 kg', '349.00', 'no'],
            ]))
            ->call('import')
            ->assertSet('importErrors', []);

        $this->assertSame(1, Item::query()->where('slug', 'mutton-biryani')->count());

        $item->refresh();

        $this->assertSame(34900, $item->price_paise);
        $this->assertFalse($item->is_in_stock);
    }

    public function test_an_import_writes_nothing_when_a_row_fails(): void
    {
        $screen = Livewire::actingAs($this->admin)
            ->test(ItemList::class)
            ->call('openImport')
            ->set('importFile', $this->importFile([
                ['screens-kitchen', 'biryani', 'Good Row', '', '', '1 kg', '100.00', 'yes'],
                ['no-such-store', 'biryani', 'Bad Row', '', '', '1 kg', '100.00', 'yes'],
            ]))
            ->call('import');

        // The bad row is named, and the import modal stays open to say so.
        $this->assertNotEmpty($screen->get('importErrors'));
        $screen->assertSet('showImport', true)
            ->assertSee('1 of 2 rows failed');

        // Nothing is written when any row fails, so a half-import is impossible.
        $this->assertSame(0, Item::query()->count());
    }

    /** Livewire hands a streamed download back as a base64 effect, not a response. */
    private function csvFrom(Testable $response): string
    {
        $download = $response->effects['download'] ?? null;

        $this->assertNotNull($download, 'The export produced no download.');

        return base64_decode((string) $download['content'], true) ?: '';
    }
}
