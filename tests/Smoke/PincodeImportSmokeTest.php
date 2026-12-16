<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Models\PincodeCentroid;
use App\Support\CustomerLocation;
use Database\Seeders\PincodeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Customer\Catalog\Livewire\ItemDetail;
use Modules\Customer\Shell\Livewire\LocationPicker;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\TestCase;

/**
 * A real pincode the list does not hold yet, and the import that fills it.
 *
 *   php artisan test --filter=PincodeImportSmokeTest
 */
final class PincodeImportSmokeTest extends TestCase
{
    use BuildsACustomerBasket, RefreshDatabase;

    private string $file = '';

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('pincode-import');
        $this->seed(PincodeSeeder::class);
    }

    protected function tearDown(): void
    {
        if ($this->file !== '') {
            @unlink($this->file);
        }

        parent::tearDown();
    }

    public function test_an_all_india_store_is_reachable_from_a_pincode_not_in_the_list(): void
    {
        $this->picker()->assertHasNoErrors();
        $this->get(route('customer.stores'))->assertOk()
            ->assertSeeText('No seller is available for pincode 560001 yet.')->assertDontSeeText('Smoke Kitchen');

        $this->store->forceFill(['covers_all_india' => true])->save();

        $this->picker()->assertHasNoErrors();
        $this->assertSame('560001', session(CustomerLocation::SESSION_KEY));
        $this->get(route('customer.stores'))->assertOk()
            ->assertSeeText('Smoke Kitchen')->assertDontSeeText('No seller is available');
    }

    public function test_the_product_page_answers_the_same_for_a_pincode_not_in_the_list(): void
    {
        $item = $this->makePublishedItem('Family pack');

        Livewire::test(ItemDetail::class, ['id' => $item->id])
            ->set('activeTab', 'delivery')
            ->set('pincode', '560001')->call('checkDelivery')
            ->assertHasNoErrors()->assertSee('does not deliver to 560001')
            ->set('pincode', '110001')->call('checkDelivery')
            ->assertSee('does not deliver to 110001');
    }

    /** data.gov.in layout: one row per post office, BOM, capitals, NA coordinates. */
    public function test_a_full_size_directory_imports(): void
    {
        $this->file = (string) tempnam(sys_get_temp_dir(), 'pin');
        $out = fopen($this->file, 'wb');
        fwrite($out, "\xEF\xBB\xBFcirclename,regionname,divisionname,officename,pincode,officetype,delivery,district,statename,latitude,longitude\n");

        foreach (range(0, 19499) as $i) {
            foreach (['HO', 'BO'] as $office) {
                fputcsv($out, ['Circle', 'Region', 'Division', "Office {$i}", 560001 + $i, $office, 'Delivery', 'BENGALURU URBAN', 'KARNATAKA', '12.97', '77.59']);
            }
        }

        fputcsv($out, ['C', 'R', 'D', 'No point', 600001, 'BO', 'Delivery', 'CHENNAI', 'TAMIL NADU', 'NA', 'NA']);
        fclose($out);

        $this->artisan('pincodes:import', ['file' => $this->file])->assertSuccessful();
        $this->artisan('pincodes:import', ['file' => $this->file])->assertSuccessful();

        $this->assertSame(19500 + 1 + 11, PincodeCentroid::query()->count());
        $row = PincodeCentroid::query()->findOrFail('560001');
        $this->assertSame(['Bengaluru Urban', 'Karnataka'], [$row->city, $row->state]);
        $unplaced = PincodeCentroid::query()->findOrFail('600001');
        $this->assertSame('Chennai', $unplaced->city);
        $this->assertFalse($unplaced->hasLocation(), 'Listed without a location, never at 0,0.');
        $this->picker()->assertHasNoErrors();
    }

    private function picker(): Testable
    {
        return Livewire::test(LocationPicker::class)->set('pincode', '560001')->call('apply');
    }
}
