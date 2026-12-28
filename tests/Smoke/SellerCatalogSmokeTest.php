<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\ItemStatus;
use App\Models\Item;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Seller\Catalog\Livewire\ItemForm;
use Modules\Seller\Catalog\Livewire\ItemList;
use Tests\Smoke\Concerns\BuildsASellerCatalog;
use Tests\Smoke\Concerns\MakesSubcategories;
use Tests\TestCase;

/**
 * The seller Catalog screens that handle one item at a time: the list, and the
 * form behind Add item and Edit.
 *
 * Bulk actions, import, export and the stock board are covered by
 * SellerCatalogBulkSmokeTest.
 *
 *   php artisan test --testsuite=Smoke
 */
final class SellerCatalogSmokeTest extends TestCase
{
    use BuildsASellerCatalog, RefreshDatabase;
    use MakesSubcategories;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildOrderFixture('smoke-seller-catalog');
    }

    public function test_every_catalog_screen_loads(): void
    {
        $item = $this->makePublishedItem();

        $this->actingAs($this->owner);

        foreach ([
            route('seller.item.index'),
            route('seller.item.create'),
            route('seller.item.stock'),
            route('seller.item.edit', ['id' => $item->id]),
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }

    /** Scoped in the repository, so a rival's row is simply not in the query. */
    public function test_the_list_shows_only_this_stores_items(): void
    {
        $mine = $this->makePublishedItem('My biryani');
        $theirs = $this->makeRivalItem($this->makeRivalStore('smoke-seller-catalog'), 'Their biryani');

        Livewire::actingAs($this->owner)
            ->test(ItemList::class)
            ->assertSee($mine->name)
            ->assertDontSee($theirs->name);
    }

    /**
     * The IDOR check on the panel's only `{id}` catalog route. A 404, not a
     * 403: a store has no business learning the row exists.
     */
    public function test_another_stores_item_cannot_be_opened(): void
    {
        $theirs = $this->makeRivalItem($this->makeRivalStore('smoke-seller-catalog'));

        $this->actingAs($this->owner)
            ->get(route('seller.item.edit', ['id' => $theirs->id]))
            ->assertNotFound();
    }

    /** A new row waits for ZooneOne, in the signed-in store, whatever the form says. */
    public function test_a_seller_creates_an_item_that_waits_for_approval(): void
    {
        Livewire::actingAs($this->owner)
            ->test(ItemForm::class)
            ->set('form.category_id', (string) $this->ownCategory($this->category)->id)
            ->set('form.name', 'Paneer tikka')
            ->set('form.unit_quantity', '250')->set('form.selling_unit_id', $this->unitId('g'))
            ->set('form.price_rupees', '180.50')
            ->set('form.stock_qty', '10')
            ->call('submit')
            ->assertHasNoErrors();

        $item = Item::query()->where('name', 'Paneer tikka')->firstOrFail();

        $this->assertSame((int) $this->store->id, (int) $item->seller_id);
        $this->assertSame(ItemStatus::PendingReview, $item->status);
        // Rupees in, integer paise stored — never a float.
        $this->assertSame(18050, (int) $item->price_paise);
        $this->assertSame('paneer-tikka', $item->slug);
    }

    /** Per-field validation with a message of its own, per docs/rules/validation.md. */
    public function test_a_blank_form_reports_each_missing_field(): void
    {
        Livewire::actingAs($this->owner)
            ->test(ItemForm::class)
            ->set('form.name', '')
            ->set('form.unit_quantity', '')
            ->set('form.price_rupees', '')
            ->set('form.stock_qty', '10')
            ->call('submit')
            ->assertHasErrors([
                'form.name' => 'required',
                'form.unit_quantity' => 'required',
                'form.selling_unit_id' => 'required',
                'form.price_rupees' => 'required',
            ])
            // Optional: only variations need a subcategory.
            ->assertHasNoErrors('form.category_id')
            // The first invalid field in on-screen order, not the first reported.
            ->assertDispatched('crud-focus-invalid', field: 'name');
    }

    /** The slug is not a field: a repeated name in one catalog gets a numbered slug. */
    public function test_a_repeated_name_gets_a_numbered_slug(): void
    {
        $this->makePublishedItem('Family pack');

        Livewire::actingAs($this->owner)
            ->test(ItemForm::class)
            ->set('form.category_id', (string) $this->ownCategory($this->category)->id)
            ->set('form.name', 'Family pack')
            ->set('form.unit_quantity', '1')->set('form.selling_unit_id', $this->unitId('kg'))
            ->set('form.price_rupees', '100')
            ->set('form.stock_qty', '10')
            ->call('submit')
            ->assertHasNoErrors();

        $this->assertTrue(Item::query()->where('slug', 'family-pack-2')->exists());
    }

    /** Renaming an item keeps its slug, so its storefront URL never moves. */
    public function test_an_edit_keeps_the_slug(): void
    {
        $item = $this->makePublishedItem('Family pack');

        Livewire::actingAs($this->owner)
            ->test(ItemForm::class, ['id' => $item->id])
            ->set('form.category_id', (string) $this->ownCategory($this->category)->id)
            ->set('form.name', 'Party pack')
            ->set('form.stock_qty', '10')
            ->call('submit')
            ->assertHasNoErrors();

        $this->assertSame('family-pack', $item->refresh()->slug);
    }

    /** Two stores may both sell a masala-dosa, so the slug clash is per store. */
    public function test_another_stores_slug_is_not_a_clash(): void
    {
        $theirs = $this->makeRivalItem(
            $this->makeRivalStore('smoke-seller-catalog'),
            'Shared name',
        );

        Livewire::actingAs($this->owner)
            ->test(ItemForm::class)
            ->set('form.category_id', (string) $this->ownCategory($this->category)->id)
            ->set('form.name', 'Shared name')
            ->set('form.unit_quantity', '1')->set('form.selling_unit_id', $this->unitId('kg'))
            ->set('form.price_rupees', '100')
            ->set('form.stock_qty', '10')
            ->call('submit')
            ->assertHasNoErrors();

        $this->assertSame(2, Item::query()->where('slug', $theirs->slug)->count());
    }

    /** A category outside the store's own subcategories is refused by the rule, not hidden. */
    public function test_a_category_from_another_vertical_is_refused(): void
    {
        $other = $this->makeForeignCategory();

        Livewire::actingAs($this->owner)
            ->test(ItemForm::class)
            ->set('form.category_id', (string) $other->id)
            ->set('form.name', 'Cough syrup')
            ->set('form.unit_quantity', '100')->set('form.selling_unit_id', $this->unitId('ml'))
            ->set('form.price_rupees', '90')
            ->set('form.stock_qty', '10')
            ->call('submit')
            ->assertHasErrors(['form.category_id']);
    }

    /** An edit writes to the row it loaded, and leaves the status alone. */
    public function test_an_edit_saves_without_touching_moderation(): void
    {
        $item = $this->makePublishedItem('Family pack', '200');

        Livewire::actingAs($this->owner)
            ->test(ItemForm::class, ['id' => $item->id])
            ->set('form.category_id', (string) $this->ownCategory($this->category)->id)
            ->set('form.price_rupees', '260')
            ->set('form.stock_qty', '10')
            ->call('submit')
            ->assertHasNoErrors();

        $item->refresh();

        $this->assertSame(26000, (int) $item->price_paise);
        $this->assertSame(ItemStatus::Published, $item->status);
    }

    /** A leftover draft is sent for approval the next time the seller saves it. */
    public function test_saving_an_old_draft_sends_it_for_approval(): void
    {
        $draft = $this->makeDraftItem();

        Livewire::actingAs($this->owner)
            ->test(ItemForm::class, ['id' => $draft->id])
            ->set('form.category_id', (string) $this->ownCategory($this->category)->id)
            ->set('form.stock_qty', '10')
            ->call('submit')
            ->assertHasNoErrors();

        $this->assertSame(ItemStatus::PendingReview, $draft->refresh()->status);
    }

    /** Saving a rejected product sends it to ZooneOne again. */
    public function test_saving_a_rejected_item_sends_it_again(): void
    {
        $item = $this->makePublishedItem();
        $item->forceFill(['status' => ItemStatus::Rejected, 'status_reason' => 'Wrong photo'])->save();

        Livewire::actingAs($this->owner)
            ->test(ItemForm::class, ['id' => $item->id])
            ->set('form.category_id', (string) $this->ownCategory($this->category)->id)
            ->set('form.price_rupees', '150')
            ->set('form.stock_qty', '10')
            ->call('submit')
            ->assertHasNoErrors();

        $this->assertSame(ItemStatus::PendingReview, $item->refresh()->status);
        $this->assertNull($item->status_reason);
    }
}
