<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Catalog\Data\ItemData;
use App\Actions\Catalog\UpsertItemAction;
use App\Enums\AttributeInputType;
use App\Enums\BusinessType;
use App\Models\CatalogAttribute;
use App\Models\Category;
use App\Models\Item;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Modules\Seller\Catalog\Livewire\ItemForm;
use Modules\Seller\Catalog\Livewire\ItemVariants;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Smoke\Booking\Concerns\BuildsAServiceProvider;
use Tests\Smoke\Concerns\MakesSubcategories;
use Tests\TestCase;

/**
 * The Photo tips box above every seller photo upload: the rules and the right /
 * wrong pictures follow the store's business type (StoreWords), on Add and Edit,
 * on the main photos and on each variation's photos. A guide only.
 *
 *   php artisan test --filter=PhotoTipsSmokeTest
 */
final class PhotoTipsSmokeTest extends TestCase
{
    use BuildsAServiceProvider, MakesSubcategories, RefreshDatabase;

    private const PRODUCT = ['First photo shows the front of the product', 'Plain light background',
        'Show every side in the other photos', 'product-good.svg', 'product-busy.svg', 'product-text.svg', 'product-blurry.svg'];

    private const FOOD = ['First photo shows the dish on its plate, from above or at a slight angle',
        'Your real dish, not a photo from the internet', 'food-good.svg', 'food-text.svg', 'food-blurry.svg', 'food-dark.svg'];

    private const SERVICE = ['Real photos of your work or your shop', 'No stock photos or photos from the internet',
        'service-good.svg', 'service-stock.svg', 'service-text.svg', 'service-blurry.svg'];

    /** @return array<string, array{BusinessType, list<string>, list<string>}> */
    public static function itemStores(): array
    {
        return [
            'product' => [BusinessType::Product, self::PRODUCT, [...self::FOOD, ...self::SERVICE]],
            'food' => [BusinessType::Food, self::FOOD, [...self::PRODUCT, ...self::SERVICE]],
        ];
    }

    /** @param  list<string>  $mine  @param  list<string>  $others */
    #[DataProvider('itemStores')]
    public function test_add_and_edit_show_the_store_s_own_tips(BusinessType $type, array $mine, array $others): void
    {
        $subcategory = $this->storeOf($type);
        $item = app(UpsertItemAction::class)->handle(ItemData::fromArray([
            'seller_id' => $this->store->id, 'category_id' => $subcategory->id,
            'name' => 'Tips item', 'unit_label' => '1 kg', 'price_rupees' => '120',
        ]));

        foreach ([route('seller.item.create'), route('seller.item.edit', ['id' => $item->id])] as $url) {
            $this->seesTips($this->get($url)->assertOk(), $mine, $others);
        }
    }

    /** @param  list<string>  $mine  @param  list<string>  $others */
    #[DataProvider('itemStores')]
    public function test_each_variation_row_and_the_variations_card_show_the_tips(BusinessType $type, array $mine, array $others): void
    {
        $subcategory = $this->storeOf($type);
        $size = CatalogAttribute::query()->create([
            'category_id' => $subcategory->id, 'name' => 'Size', 'input_type' => AttributeInputType::Dropdown,
            'is_required' => false, 'is_variation' => true, 'sort_order' => 0,
        ]);
        $options = array_map(fn (string $value): string => (string) $size->options()->create(['value' => $value, 'sort_order' => 0])->id, ['Half', 'Full']);

        $form = Livewire::test(ItemForm::class)
            ->set('form.category_id', (string) $subcategory->id)->set('form.name', 'Tips variable')
            ->set('form.product_type', 'variable')->call('addVariantRow')->call('addVariantRow');
        // The main photos and both rows.
        $this->assertSame(3, substr_count($form->html(), 'data-photo-tips'));
        $form->assertSee($mine)->assertDontSee($others);

        $food = $type === BusinessType::Food;
        foreach ($options as $i => $option) {
            $form->set("newVariants.{$i}.options.{$size->id}", $option)->set("newVariants.{$i}.price_rupees", '100')
                ->set("newVariants.{$i}.stock_qty", $food ? '' : '5');
        }
        $form->set('form.food_type', $food ? 'veg' : '')->call('submit')->assertHasNoErrors();
        $product = Item::query()->whereNull('parent_item_id')->where('name', 'Tips variable')->firstOrFail();

        Livewire::test(ItemVariants::class, ['itemId' => $product->id])
            ->assertDontSee('data-photo-tips', false)
            ->call('add')->assertSee('data-photo-tips', false)->assertSee($mine)->assertDontSee($others);
    }

    public function test_add_and_edit_service_show_the_service_tips(): void
    {
        $this->buildServiceProvider('photo-tips');
        $this->actingAs($this->owner);

        foreach ([route('seller.service.create'), route('seller.service.edit', ['id' => $this->service->id])] as $url) {
            $this->seesTips($this->get($url)->assertOk(), self::SERVICE, [...self::PRODUCT, ...self::FOOD]);
        }
    }

    /** @param  list<string>  $mine  @param  list<string>  $others */
    private function seesTips(TestResponse $page, array $mine, array $others): void
    {
        $page->assertSee(['data-photo-tips', 'Photo tips', 'Hide tips', 'zoPhotoTips', 'loading="lazy"'], false)
            ->assertSee(['No text, logo, watermark or price on the photo', 'Good light, sharp, not blurry', ...$mine])
            ->assertDontSee($others);
    }

    private function storeOf(BusinessType $type): Category
    {
        $this->buildApprovedStore('photo-tips-'.$type->value, $type);
        $this->actingAs($this->owner);

        return $this->ownCategory($this->marketplaceCategory);
    }
}
