<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Models\Item;
use App\Models\ItemChangeRequest;
use App\Models\SellingUnit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Admin\SellingUnit\Livewire\SellingUnitForm;
use Modules\Admin\SellingUnit\Livewire\SellingUnitList;
use Modules\Seller\Catalog\Livewire\ItemForm;
use Tests\Smoke\Concerns\BuildsASellerCatalog;
use Tests\Smoke\Concerns\MakesSubcategories;
use Tests\TestCase;

/**
 * Marketplace Management → Selling Units.
 *
 *   php artisan test --filter=SellingUnitAdminSmokeTest
 */
final class SellingUnitAdminSmokeTest extends TestCase
{
    use BuildsASellerCatalog, MakesSubcategories, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildOrderFixture('selling-unit-admin');
    }

    private function unit(string $shortName): SellingUnit
    {
        return SellingUnit::query()->where('short_name', $shortName)->sole();
    }

    private function list(): mixed
    {
        return Livewire::actingAs($this->marketplaceAdmin)->test(SellingUnitList::class);
    }

    private function linked(string $quantity, string $shortName): Item
    {
        $item = $this->makePublishedItem('Rice');
        $item->update(['unit_label' => "{$quantity} {$shortName}", 'unit_quantity' => $quantity, 'selling_unit_id' => $this->unit($shortName)->id]);

        return $item;
    }

    public function test_only_an_admin_opens_the_screen(): void
    {
        $this->actingAs($this->owner)->get(route('admin.selling-unit.index'))->assertForbidden();
        $this->actingAs($this->marketplaceAdmin)->get(route('admin.selling-unit.index'))->assertOk()->assertSee('Kilogram');
    }

    public function test_a_unit_is_added_and_its_short_name_is_unique_in_any_case(): void
    {
        $form = Livewire::actingAs($this->marketplaceAdmin)->test(SellingUnitForm::class)
            ->call('submit')->assertHasErrors(['form.name', 'form.short_name', 'form.used_for'])
            ->set('form.name', 'Kilo')->set('form.short_name', 'KG')->set('form.used_for', 'product')
            ->call('submit')->assertHasErrors('form.short_name')->assertDispatched('crud-focus-invalid', field: 'short_name');

        $form->set('form.name', 'Metre')->set('form.short_name', 'm')->call('submit')->assertHasNoErrors();
        $this->assertTrue($this->unit('m')->is_active);

        Livewire::test(SellingUnitForm::class, ['id' => $this->unit('kg')->id])->call('submit')->assertHasNoErrors();
    }

    public function test_a_used_unit_is_switched_off_not_deleted(): void
    {
        $this->linked('1', 'kg');
        $kg = $this->unit('kg');

        $list = $this->list()->call('rowAction', 'delete', $kg->id);
        $this->assertStringContainsString('Switch it off instead.', $list->get('notice')['text']);
        $this->assertModelExists($kg);

        $list->call('rowAction', 'deactivate', $kg->id);
        $this->assertFalse($kg->refresh()->is_active);

        $list->call('rowAction', 'delete', $this->unit('cup')->id);
        $this->assertSame(0, SellingUnit::query()->where('short_name', 'cup')->count());
    }

    public function test_a_unit_named_only_by_a_waiting_change_is_not_deleted(): void
    {
        $item = $this->linked('1', 'kg');
        Livewire::actingAs($this->owner)->test(ItemForm::class, ['id' => $item->id])
            ->set('form.category_id', (string) $this->ownCategory($this->category)->id)
            ->set('form.stock_qty', '5')->set('form.selling_unit_id', $this->unitId('dozen'))
            ->call('submit')->assertHasNoErrors();
        $this->assertSame(1, ItemChangeRequest::query()->count());

        $this->list()->call('rowAction', 'delete', $this->unit('dozen')->id);
        $this->assertModelExists($this->unit('dozen'));
    }
}
