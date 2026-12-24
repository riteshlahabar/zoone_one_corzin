<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\BusinessType;
use App\Enums\DeliveryType;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Item;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Modules\Seller\Catalog\Livewire\ItemList;
use Modules\Seller\Catalog\Livewire\ServiceList;
use Tests\Smoke\Concerns\BuildsASellerStore;
use Tests\Smoke\Concerns\ReadsAnExport;
use Tests\TestCase;

/**
 * All services lists only this store's services; a Both store's item list
 * lists only its products. Foreign ids are refused on every row action.
 *
 *   php artisan test --filter=SellerServiceListSmokeTest
 */
final class SellerServiceListSmokeTest extends TestCase
{
    use BuildsASellerStore, ReadsAnExport, RefreshDatabase;

    private Category $category;

    private Item $service;

    private Item $product;

    private Item $foreign;

    protected function setUp(): void
    {
        parent::setUp();

        // An import error file goes to the private disk.
        Storage::fake('local');
        $this->buildApprovedStore('svc-list', BusinessType::Service);
        $this->category = Category::query()->create([
            'parent_id' => $this->marketplaceCategory->id,
            'name' => 'Home', 'slug' => 'home', 'sort_order' => 1, 'is_active' => true,
        ]);
        $this->service = $this->item($this->store, 'service', 'Deep Home Cleaning');
        $this->product = $this->item($this->store, 'product', 'Steel Bottle');
        $this->foreign = $this->item($this->otherStore(), 'service', 'Rival Plumbing');
        $this->actingAs($this->owner);
    }

    public function test_all_services_lists_only_this_stores_services(): void
    {
        Livewire::test(ServiceList::class)
            ->assertSee('Deep Home Cleaning')
            ->assertDontSee('Steel Bottle')
            ->assertDontSee('Rival Plumbing');
    }

    public function test_a_foreign_or_product_id_is_refused_on_every_row_action(): void
    {
        foreach ([$this->foreign, $this->product] as $row) {
            Livewire::test(ServiceList::class)->call('rowAction', 'edit', $row->id)->assertNoRedirect();
            Livewire::test(ServiceList::class)->call('rowAction', 'stock', $row->id);
            $this->assertTrue((bool) $row->refresh()->is_in_stock);
        }

        Livewire::test(ServiceList::class)->call('rowAction', 'edit', $this->service->id)
            ->assertRedirect(route('seller.service.edit', ['id' => $this->service->id]));
        Livewire::test(ServiceList::class)->call('rowAction', 'stock', $this->service->id);
        $this->assertFalse((bool) $this->service->refresh()->is_in_stock);
    }

    /** Point 9: no per-service Publish; services are made available or unavailable, own rows only. */
    public function test_services_are_made_available_or_unavailable_in_bulk(): void
    {
        $this->service->forceFill(['is_in_stock' => true])->save();
        $this->foreign->forceFill(['is_in_stock' => true])->save();

        Livewire::test(ServiceList::class)
            ->assertDontSeeHtml('publishItem(')
            ->set('selected', [(string) $this->service->id, (string) $this->foreign->id])
            ->call('bulkAction', 'out-of-stock');

        $this->assertFalse((bool) $this->service->refresh()->is_in_stock);
        $this->assertTrue((bool) $this->foreign->refresh()->is_in_stock, 'Another store\'s service is never touched.');
    }

    public function test_a_both_stores_product_list_excludes_services(): void
    {
        $this->markTestSkipped('A store selling several business types returns with multi-category stores (decision #45).');

        Livewire::test(ItemList::class)
            ->assertSee('Steel Bottle')
            ->assertDontSee('Deep Home Cleaning')
            ->assertSee('Add product');
    }

    public function test_the_export_holds_only_own_services(): void
    {
        $csv = $this->csvFrom(Livewire::test(ServiceList::class)->call('export', 'csv'));

        $this->assertStringContainsString('Deep Home Cleaning', $csv);
        $this->assertStringNotContainsStringIgnoringCase('slug', (string) strtok($csv, "\n"));
        $this->assertStringNotContainsString('Steel Bottle', $csv);
        $this->assertStringNotContainsString('Rival Plumbing', $csv);
    }

    public function test_the_import_writes_services_into_this_store_only(): void
    {
        $csv = implode(',', ServiceList::IMPORT_COLUMNS)."\n"
            ."home,AC Repair,599,,60,120,yes,no,99,yes\n"
            // An existing name updates that service rather than adding one.
            ."home,Deep Home Cleaning,899,,90,120,,,,\n";

        Livewire::test(ServiceList::class)
            ->set('importFile', UploadedFile::fake()->createWithContent('services.csv', $csv))
            ->call('import')
            ->assertHasNoErrors()
            ->assertSet('importErrors', []);

        $repair = Item::query()->where('name', 'AC Repair')->sole();
        $this->assertSame((int) $this->store->id, (int) $repair->seller_id);
        $this->assertSame('service', $repair->kind->value);
        $this->assertSame(9900, (int) $repair->visit_fee_paise);
        $this->assertSame(1, $repair->packages()->count());
        $this->assertSame(89900, (int) $this->service->refresh()->price_paise);
    }

    public function test_an_import_row_naming_a_product_is_refused(): void
    {
        $csv = implode(',', ServiceList::IMPORT_COLUMNS)."\n"
            ."home,{$this->product->name},599,,60,120,,,,\n";

        Livewire::test(ServiceList::class)
            ->set('importFile', UploadedFile::fake()->createWithContent('services.csv', $csv))
            ->call('import');

        $this->assertSame('product', $this->product->refresh()->kind->value);
        $this->assertSame('Steel Bottle', $this->product->name);
    }

    private function item(Seller $seller, string $kind, string $name): Item
    {
        return Item::query()->create([
            'seller_id' => $seller->id, 'category_id' => $this->category->id, 'kind' => $kind,
            'name' => $name, 'slug' => str($name)->slug()->value(), 'is_in_stock' => true,
            'unit_label' => $kind === 'service' ? 'service' : '1 piece', 'price_paise' => 49900,
            'duration_min_minutes' => $kind === 'service' ? 60 : null,
            'duration_max_minutes' => $kind === 'service' ? 90 : null,
        ]);
    }

    private function otherStore(): Seller
    {
        $user = User::query()->create([
            'name' => 'Rival', 'email' => 'rival@zooneone.test', 'password' => 'password',
            'role' => UserRole::Seller, 'is_active' => true,
        ]);

        return Seller::query()->create([
            'user_id' => $user->id, 'category_id' => $this->marketplaceCategory->id,
            'store_name' => 'Rival Store', 'slug' => 'rival-store', 'phone' => '9900110033',
            'address_line' => '2 Test Road', 'city' => 'Pune', 'state' => 'Maharashtra',
            'pincode' => '411001', 'lat' => '18.52', 'lng' => '73.85', 'zone_radius_km' => '5.00',
            'delivery_type' => DeliveryType::Seller->value,
        ]);
    }
}
