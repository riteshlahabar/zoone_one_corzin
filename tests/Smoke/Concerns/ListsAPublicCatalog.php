<?php

declare(strict_types=1);

namespace Tests\Smoke\Concerns;

use App\Actions\Catalog\Data\ItemData;
use App\Actions\Catalog\PublishOwnItemAction;
use App\Actions\Catalog\UpsertItemAction;
use App\Models\Category;
use App\Models\Item;
use Livewire\Livewire;
use Modules\Customer\Catalog\Livewire\ItemListing;

/**
 * The bits the `/c/{category}` assertions lean on: a sub-category under the
 * fixture's root, a published row inside any category, and the names the
 * listing is currently showing.
 *
 * Kept apart from CustomerCatalogSmokeTest so neither file has two reasons to
 * change — one builds the shelf, the other makes claims about it.
 */
trait ListsAPublicCatalog
{
    /** A live sibling of the fixture's subcategory, under the store's marketplace category. */
    private function makeSubCategory(string $name, string $slug): Category
    {
        return Category::query()->create([
            'super_category_id' => $this->vertical->id,
            'parent_id' => $this->marketplaceCategory->id,
            'name' => $name,
            'slug' => $slug,
            'sort_order' => 1,
            'is_active' => true,
        ]);
    }

    /** Published through the real actions, so the fixture cannot drift. */
    private function makePublishedItemIn(Category $category, string $name, string $price): Item
    {
        $item = app(UpsertItemAction::class)->handle(ItemData::fromArray([
            'seller_id' => $this->store->id,
            'category_id' => $category->id,
            'name' => $name,
            'unit_label' => '1 kg',
            'price_rupees' => $price,
        ]));

        return app(PublishOwnItemAction::class)->handle($item, $this->marketplaceAdmin);
    }

    /** @return list<string> what the listing is showing right now */
    private function listedNames(string $slug = 'biryani'): array
    {
        return Livewire::test(ItemListing::class, ['category' => $slug])
            ->viewData('items')
            ->pluck('name')
            ->all();
    }
}
