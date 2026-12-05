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

    /** A new row is a Draft, in the signed-in store, whatever the form says. */
    public function test_a_seller_creates_an_item_as_a_draft(): void
    {
        Livewire::actingAs($this->owner)
            ->test(ItemForm::class)
            ->set('form.category_id', (string) $this->category->id)
            ->set('form.name', 'Paneer tikka')
            ->set('form.unit_label', '250 g')
            ->set('form.price_rupees', '180.50')
            ->call('submit')
            ->assertHasNoErrors();

        $item = Item::query()->where('name', 'Paneer tikka')->firstOrFail();

        $this->assertSame((int) $this->store->id, (int) $item->seller_id);
        $this->assertSame(ItemStatus::Draft, $item->status);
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
            ->set('form.unit_label', '')
            ->set('form.price_rupees', '')
            ->call('submit')
            ->assertHasErrors([
                'form.category_id' => 'required',
                'form.name' => 'required',
                'form.unit_label' => 'required',
                'form.price_rupees' => 'required',
            ])
            // The first invalid field in on-screen order, not the first reported.
            ->assertDispatched('crud-focus-invalid', field: 'category_id');
    }

    /** A slug is unique inside one catalog, and the clash is shown on that field. */
    public function test_a_duplicate_slug_is_reported_on_the_slug_field(): void
    {
        $existing = $this->makePublishedItem('Family pack');

        Livewire::actingAs($this->owner)
            ->test(ItemForm::class)
            ->set('form.category_id', (string) $this->category->id)
            ->set('form.name', 'Something else')
            ->set('form.unit_label', '1 kg')
            ->set('form.price_rupees', '100')
            ->set('form.slug', $existing->slug)
            ->call('submit')
            ->assertHasErrors('form.slug');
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
            ->set('form.category_id', (string) $this->category->id)
            ->set('form.name', 'Shared name')
            ->set('form.unit_label', '1 kg')
            ->set('form.price_rupees', '100')
            ->call('submit')
            ->assertHasNoErrors();

        $this->assertSame(2, Item::query()->where('slug', $theirs->slug)->count());
    }

    /** A category outside the store's own vertical is refused by the rule, not hidden. */
    public function test_a_category_from_another_vertical_is_refused(): void
    {
        $other = $this->makeForeignCategory();

        Livewire::actingAs($this->owner)
            ->test(ItemForm::class)
            ->set('form.category_id', (string) $other->id)
            ->set('form.name', 'Cough syrup')
            ->set('form.unit_label', '100 ml')
            ->set('form.price_rupees', '90')
            ->call('submit')
            ->assertHasErrors(['form.category_id']);
    }

    /** An edit writes to the row it loaded, and leaves the status alone. */
    public function test_an_edit_saves_without_touching_moderation(): void
    {
        $item = $this->makePublishedItem('Family pack', '200');

        Livewire::actingAs($this->owner)
            ->test(ItemForm::class, ['id' => $item->id])
            ->set('form.price_rupees', '260')
            ->call('submit')
            ->assertHasNoErrors();

        $item->refresh();

        $this->assertSame(26000, (int) $item->price_paise);
        $this->assertSame(ItemStatus::Published, $item->status);
    }

    /** The seller's one moderation move: Draft to PendingReview, and back from Rejected. */
    public function test_a_draft_can_be_sent_for_review(): void
    {
        $draft = $this->makeDraftItem();

        Livewire::actingAs($this->owner)
            ->test(ItemForm::class, ['id' => $draft->id])
            ->assertSet('canSendForReview', true)
            ->call('sendForReview')
            ->assertSet('canSendForReview', false);

        $this->assertSame(ItemStatus::PendingReview, $draft->refresh()->status);
    }

    /** A seller cannot publish its own row, so a queued item has nothing to send. */
    public function test_an_already_queued_item_cannot_be_sent_again(): void
    {
        $draft = $this->makeDraftItem();

        Livewire::actingAs($this->owner)
            ->test(ItemForm::class, ['id' => $draft->id])
            ->call('sendForReview')
            ->call('sendForReview');

        // Still queued, not published: the second click changed nothing.
        $this->assertSame(ItemStatus::PendingReview, $draft->refresh()->status);
    }

    /** An unsaved draft has nothing to send, and says so rather than failing. */
    public function test_an_unsaved_item_cannot_be_sent_for_review(): void
    {
        Livewire::actingAs($this->owner)
            ->test(ItemForm::class)
            ->assertSet('canSendForReview', false)
            ->call('sendForReview')
            ->assertHasNoErrors();

        $this->assertSame(0, Item::query()->count());
    }
}
