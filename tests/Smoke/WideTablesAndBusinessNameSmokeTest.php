<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Mail\TestMail;
use App\Models\BusinessSetting;
use App\Repositories\Contracts\BusinessSettingRepositoryContract;
use App\Support\BusinessName;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use Modules\Admin\Seller\Livewire\SellerList;
use Modules\Customer\Catalog\Livewire\ItemDetail;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\Smoke\Concerns\MakesAnAdmin;
use Tests\Smoke\Concerns\ReadsAnExport;
use Tests\TestCase;

/**
 * Wide lists stack small columns under big ones without losing any of them,
 * and the panels, mails and titles sign with the business name.
 *
 *   php artisan test --filter=WideTablesAndBusinessNameSmokeTest
 */
final class WideTablesAndBusinessNameSmokeTest extends TestCase
{
    use BuildsACustomerBasket;
    use MakesAnAdmin;
    use ReadsAnExport;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('wide-tables');
    }

    public function test_a_stacked_column_is_still_shown_sorted_searched_and_exported(): void
    {
        $name = 'Shree <b>Siddhivinayak</b> Electronics';
        $this->store->forceFill(['store_name' => $name, 'city' => 'Nashik'])->save();

        $screen = Livewire::actingAs($this->anAdmin())->test(SellerList::class)
            ->assertSeeHtml('<span class="crud-clamp" title="'.e($name).'">')
            ->assertDontSeeHtml('<b>Siddhivinayak</b>')
            ->assertSeeHtml('crud-heading-under')
            ->assertSee($this->store->owner->email)
            ->call('sortBy', 'city')
            ->assertSet('sortColumn', 'city')
            ->set('search', 'Nashik')
            ->assertSee($this->store->owner->email);

        $header = strtok($this->csvFrom($screen->call('export', 'csv')), "\n");

        foreach (['Store', 'Owner', 'Mobile', 'Email', 'Stores', 'Category', 'City', 'Docs', 'Approved on', 'Last active'] as $label) {
            $this->assertStringContainsString($label, (string) $header);
        }
    }

    /** Stacked under a key that is not on screen, a column would silently vanish. */
    public function test_every_stacked_column_sits_under_a_column_that_is_on_screen(): void
    {
        $checked = 0;

        foreach (File::allFiles(base_path('modules')) as $file) {
            if (! preg_match_all("/->under\('([^']+)'/", $file->getContents(), $parents)) {
                continue;
            }

            foreach (array_unique($parents[1]) as $parent) {
                preg_match("/Column::\w+\('".preg_quote($parent, '/')."',.*/", $file->getContents(), $line);

                $this->assertNotEmpty($line, "{$file->getFilename()}: no column {$parent}.");
                // Only the column's own chain: the column stacked under it may follow on the same line.
                $own = preg_split('/,\s*(?=\$|Column::)/', $line[0])[0];
                $this->assertDoesNotMatchRegularExpression('/->(under|exportOnly|hidden)\(/', $own, $file->getFilename());
                $checked++;
            }
        }

        $this->assertGreaterThan(20, $checked);
    }

    public function test_the_panel_and_the_mail_use_the_business_name_never_the_frameworks(): void
    {
        config(['app.name' => 'Laravel', 'mail.from.name' => 'Laravel']);
        $this->nameTheBusiness('Pune Bazaar');

        $this->actingAs($this->anAdmin())->get(route('admin.seller.index'))->assertOk()
            ->assertSee('| Pune Bazaar</title>', false)
            ->assertSeeInOrder(['footer-copyright', 'Pune Bazaar'], false)
            ->assertDontSee('Laravel');

        $mail = (new TestMail('smtp.example.test'))->render();
        $this->assertStringContainsString('Pune Bazaar', $mail);
        $this->assertStringNotContainsString('Laravel', $mail);
        $this->assertSame('Pune Bazaar', config('mail.from.name'));

        $this->nameTheBusiness('');
        $this->assertSame('ZooneOne', BusinessName::current());
    }

    public function test_the_product_page_shows_the_store_logo_and_letters_without_one(): void
    {
        $item = $this->makePublishedItem('Coffee beans');

        Livewire::test(ItemDetail::class, ['id' => $item->id])
            ->assertDontSeeHtml('seller-avatar is-logo');

        $this->store->forceFill(['logo_path' => 'stores/'.$this->store->id.'/logo-abc123.webp'])->save();

        Livewire::test(ItemDetail::class, ['id' => $item->id])
            ->assertSeeHtml('<img class="seller-avatar is-logo" src="'.e($this->store->refresh()->logoUrl()).'"');
    }

    private function nameTheBusiness(string $name): void
    {
        $row = BusinessSetting::query()->first() ?? new BusinessSetting(BusinessSetting::DEFAULTS);
        $row->fill(['business_name' => $name])->save();
        app(BusinessSettingRepositoryContract::class)->forget();
    }
}
