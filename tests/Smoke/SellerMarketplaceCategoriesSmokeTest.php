<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\ItemKind;
use App\Enums\SellerEvent;
use App\Enums\SellerEventActor;
use App\Enums\SuperCategoryType;
use App\Models\Category;
use App\Models\Item;
use App\Models\SellerAccountEvent;
use App\Models\SuperCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Seller\Account\Livewire\MarketplaceCategoriesForm;
use Modules\Seller\Catalog\Livewire\ProductCategoryForm;
use Tests\Smoke\Concerns\BuildsARivalStore;
use Tests\Smoke\Concerns\BuildsASellerStore;
use Tests\Smoke\Concerns\MakesSellerCategories;
use Tests\TestCase;

/**
 * Account → Profile → Marketplace categories: the seller changes which admin
 * categories the store sells in (category_seller). Only active admin
 * categories of the store's type; at least one; none removed while used;
 * every change in the account history.
 *
 *   php artisan test --testsuite=Smoke --filter=SellerMarketplaceCategoriesSmokeTest
 */
final class SellerMarketplaceCategoriesSmokeTest extends TestCase
{
    use BuildsARivalStore, BuildsASellerStore, MakesSellerCategories, RefreshDatabase;

    private Category $dairy;

    private Category $bakery;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildApprovedStore('mkt-cats');
        $this->dairy = $this->category('Dairy');
        $this->bakery = $this->category('Bakery');
        $this->store->categories()->attach($this->dairy->id);
        $this->actingAs($this->owner);
    }

    public function test_a_seller_adds_and_removes_categories_and_it_is_recorded(): void
    {
        $this->get(route('seller.account'))->assertOk()->assertSee('Marketplace categories')->assertSee('Bakery');

        Livewire::test(MarketplaceCategoriesForm::class)
            ->assertSet('form.category_ids', [(string) $this->dairy->id])
            ->set('form.category_ids', [(string) $this->bakery->id])
            ->call('submit')->assertHasNoErrors();

        $this->assertSame([(int) $this->bakery->id], $this->registered());
        $event = SellerAccountEvent::query()->where('event', SellerEvent::MarketplaceCategoriesChanged->value)->sole();
        $this->assertSame(SellerEventActor::Seller->value, $event->actor_type instanceof SellerEventActor ? $event->actor_type->value : $event->actor_type);
        $this->assertSame(['added' => ['Bakery'], 'removed' => ['Dairy']], $event->meta);

        // The store-category form now offers the new list.
        Livewire::test(ProductCategoryForm::class)->assertSee('Bakery')->assertDontSee('Dairy')
            ->assertSet('form.category_id', (string) $this->bakery->id);
    }

    public function test_at_least_one_category_must_remain(): void
    {
        Livewire::test(MarketplaceCategoriesForm::class)
            ->set('form.category_ids', [])
            ->call('submit')
            ->assertHasErrors(['form.category_ids'])
            ->assertSee('Keep at least one marketplace category.');

        $this->assertSame([(int) $this->dairy->id], $this->registered());
    }

    public function test_a_used_category_cannot_be_removed(): void
    {
        $this->ownCategory($this->dairy, ItemKind::Product, null, 'Milk');

        Livewire::test(MarketplaceCategoriesForm::class)
            ->set('form.category_ids', [(string) $this->bakery->id])
            ->call('submit')
            ->assertHasErrors(['form.category_ids'])
            ->assertSee('Dairy cannot be removed');
        $this->assertSame([(int) $this->dairy->id], $this->registered());

        // Items alone block it too.
        $this->store->categories()->attach($this->bakery->id);
        Item::query()->create([
            'seller_id' => $this->store->id, 'category_id' => $this->bakery->id,
            'name' => 'Bun', 'slug' => 'bun', 'unit_label' => '1 piece', 'price_paise' => 1000,
        ]);
        Livewire::test(MarketplaceCategoriesForm::class)
            ->set('form.category_ids', [(string) $this->dairy->id])
            ->call('submit')->assertHasErrors(['form.category_ids']);
        $this->assertSame(0, SellerAccountEvent::query()->where('event', SellerEvent::MarketplaceCategoriesChanged->value)->count());
    }

    public function test_an_inactive_or_other_type_category_cannot_be_added(): void
    {
        $inactive = $this->category('Frozen', false);
        $serviceType = Category::query()->create([
            'super_category_id' => SuperCategory::forType(SuperCategoryType::Service)->id,
            'name' => 'Plumbing', 'slug' => 'plumbing', 'sort_order' => 1, 'is_active' => true,
        ]);

        $this->get(route('seller.account'))->assertDontSee('Frozen')->assertDontSee('Plumbing');

        foreach ([$inactive, $serviceType] as $bad) {
            Livewire::test(MarketplaceCategoriesForm::class)
                ->set('form.category_ids', [(string) $this->dairy->id, (string) $bad->id])
                ->call('submit')->assertHasErrors(['form.category_ids']);
        }

        $this->assertSame([(int) $this->dairy->id], $this->registered());
    }

    public function test_a_change_touches_only_the_signed_in_store(): void
    {
        $rival = $this->rivalStore();
        $rival->categories()->attach($this->dairy->id);

        Livewire::test(MarketplaceCategoriesForm::class)
            ->set('form.category_ids', [(string) $this->bakery->id])
            ->call('submit')->assertHasNoErrors();

        $this->assertSame([(int) $this->dairy->id], $rival->categories()->pluck('categories.id')->map(fn ($id) => (int) $id)->all());
        $this->assertSame(0, SellerAccountEvent::query()->where('seller_id', $rival->id)->count());
    }

    /** @return list<int> */
    private function registered(): array
    {
        return $this->store->categories()->pluck('categories.id')->map(fn ($id): int => (int) $id)->sort()->values()->all();
    }

    private function category(string $name, bool $active = true): Category
    {
        return $this->vertical->categories()->create([
            'name' => $name, 'slug' => strtolower($name), 'sort_order' => 1, 'is_active' => $active,
        ]);
    }
}
