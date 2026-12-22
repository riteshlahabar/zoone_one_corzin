<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Models\Item;
use App\Models\ItemChangeRequest;
use App\Models\SellingUnit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Modules\Admin\ProductApproval\Livewire\ProductApprovalReview;
use Modules\Seller\Catalog\Livewire\ItemForm;
use Modules\Seller\Catalog\Livewire\ItemList;
use Tests\Smoke\Concerns\BuildsASellerCatalog;
use Tests\Smoke\Concerns\MakesSubcategories;
use Tests\TestCase;

/**
 * The seller's quantity and unit: on the form, through approval and in a file.
 *
 *   php artisan test --filter=ItemSellingUnitSmokeTest
 */
final class ItemSellingUnitSmokeTest extends TestCase
{
    use BuildsASellerCatalog, MakesSubcategories, RefreshDatabase;

    private Item $item;

    protected function setUp(): void
    {
        parent::setUp();

        // An import error file goes to the private disk.
        Storage::fake('local');
        $this->buildOrderFixture('item-selling-unit');
        $this->ownCategory($this->category);
        $this->item = $this->makePublishedItem('Rice');
        $this->item->forceFill(['stock_qty' => 5])->save();
    }

    private function form(): mixed
    {
        return Livewire::actingAs($this->owner)->test(ItemForm::class, ['id' => $this->item->id])
            ->set('form.category_id', (string) $this->item->category_id);
    }

    private function unitIs(string $label, ?string $quantity = null, ?string $shortName = null): void
    {
        $this->item->forceFill([
            'unit_label' => $label, 'unit_quantity' => $quantity,
            'selling_unit_id' => $shortName === null ? null : (int) $this->unitId($shortName),
        ])->save();
    }

    /** @return array{0: string, 1: ?string, 2: ?int} */
    private function live(): array
    {
        $item = $this->item->refresh();

        return [$item->unit_label, $item->unit_quantity, $item->selling_unit_id === null ? null : (int) $item->selling_unit_id];
    }

    private function import(string $unit): mixed
    {
        return Livewire::actingAs($this->owner)->test(ItemList::class)->call('openImport')
            ->set('importFile', $this->sellerImportFile([
                [$this->category->name, 'Rice', $this->item->slug, '', $unit, '210', '1', '5'],
            ]))->call('import');
    }

    public function test_a_new_item_is_labelled_from_its_quantity_and_unit(): void
    {
        Livewire::actingAs($this->owner)->test(ItemForm::class)
            ->set('form.category_id', (string) $this->item->category_id)->set('form.name', 'Ghee')
            ->set('form.price_rupees', '90')->set('form.stock_qty', '3')
            ->set('form.unit_quantity', '0.0005')->set('form.selling_unit_id', $this->unitId('plate'))
            ->call('submit')->assertHasErrors(['form.unit_quantity', 'form.selling_unit_id'])
            ->assertDispatched('crud-focus-invalid', field: 'unit_quantity')
            ->set('form.unit_quantity', '1.50')->set('form.selling_unit_id', $this->unitId('kg'))
            ->call('submit')->assertHasNoErrors();

        $this->assertSame('1.5 kg', Item::query()->where('name', 'Ghee')->sole()->unit_label);
    }

    public function test_an_older_text_stays_while_only_the_price_changes(): void
    {
        $this->unitIs('Family pack');

        $this->form()->assertSee('Family pack')->assertSet('form.unit_quantity', '')
            ->set('form.price_rupees', '230')->call('submit')->assertHasNoErrors();
        $this->assertSame(['Family pack', null, null], $this->live());
        $this->assertSame(0, ItemChangeRequest::query()->count());

        $this->form()->set('form.unit_quantity', '2')->call('submit')->assertHasErrors('form.selling_unit_id');
    }

    public function test_another_spelling_is_not_rewritten_and_queues_nothing(): void
    {
        $this->unitIs('1 KG', '1', 'kg');
        $this->form()->set('form.price_rupees', '230')->call('submit')->assertHasNoErrors();

        $this->assertSame('1 KG', $this->live()[0]);
        $this->assertSame(0, ItemChangeRequest::query()->count());
    }

    public function test_a_new_unit_waits_and_is_applied_whole(): void
    {
        $this->unitIs('1 kg', '1', 'kg');
        $this->form()->set('form.unit_quantity', '500')->set('form.selling_unit_id', $this->unitId('g'))
            ->call('submit')->assertHasNoErrors();
        $this->assertSame(['1 kg', '1', (int) $this->unitId('kg')], $this->live());

        // Switched off after it was sent: the change stands.
        SellingUnit::query()->where('short_name', 'g')->update(['is_active' => false]);
        $this->form()->assertSee('no longer offered')->assertSet('form.unit_quantity', '500');

        $review = Livewire::actingAs($this->marketplaceAdmin)->test(ProductApprovalReview::class, ['id' => $this->item->id])
            ->assertSee('500 g')->assertDontSee('unit_quantity');
        $review->call('approve')->assertRedirect();
        $this->assertSame(['500 g', '500', (int) $this->unitId('g')], $this->live());
    }

    public function test_a_text_that_waited_before_units_existed_leaves_no_half_unit(): void
    {
        $this->unitIs('1 kg', '1', 'kg');
        (new ItemChangeRequest)->forceFill([
            'item_id' => $this->item->id, 'seller_id' => $this->store->id, 'status' => 'pending',
            'proposed' => ['fields' => ['unit_label' => 'Big pack']],
        ])->save();

        $this->form()->assertSee('Big pack')->assertSet('form.selling_unit_id', '');
        $this->approveProduct($this->item);
        $this->assertSame(['Big pack', null, null], $this->live());
    }

    public function test_a_file_needs_a_listed_unit_unless_the_text_is_unchanged(): void
    {
        $this->unitIs('Family pack');
        $this->import('Family pack')->assertSet('importFailure', null);
        $this->assertSame(['Family pack', null, null], $this->live());
        $this->assertSame(21000, (int) $this->item->price_paise);

        [$failure] = $this->import('2 sacks')->get('importErrors');
        $this->assertSame(2, $failure['line']);
        $failure = $failure['message'];
        $this->assertStringContainsString('"2 sacks" is not a selling unit you can use.', $failure);
        $this->assertStringContainsString('kg', $failure);

        $this->import('500gm')->assertSet('importFailure', null);
        $this->assertSame('500 g', ItemChangeRequest::query()->sole()->proposed['fields']['unit_label']);
    }
}
