<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Catalog\AdjustItemPricesAction;
use App\Actions\Catalog\Data\ItemData;
use App\Actions\Catalog\DeleteCategoryAction;
use App\Actions\Catalog\PublishOwnItemAction;
use App\Actions\Catalog\ToggleStockAction;
use App\Actions\Catalog\UpsertItemAction;
use App\Enums\DeliveryType;
use App\Enums\ItemStatus;
use App\Enums\SuperCategoryType;
use App\Enums\UserRole;
use App\Exceptions\DeleteBlockedException;
use App\Models\Category;
use App\Models\CommissionSlab;
use App\Models\Item;
use App\Models\Seller;
use App\Models\SuperCategory;
use App\Models\User;
use App\Repositories\Contracts\ItemRepositoryContract;
use App\Support\IstDate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

/**
 * The Item domain behind admin menu 4: moderation status, the two stock flags
 * and the bulk price change. The screens come next; these are the rules they
 * will call.
 *
 *   php artisan test --testsuite=Smoke
 */
final class ItemCatalogSmokeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Seller $seller;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::query()->create([
            'name' => 'Catalog Admin',
            'email' => 'catalog-admin@zooneone.test',
            'password' => 'password',
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $slab = CommissionSlab::query()->create([
            'name' => 'Catalog default',
            'rate_bps' => 1000,
            'effective_from' => IstDate::today(),
            'is_active' => true,
        ]);

        $vertical = SuperCategory::forType(SuperCategoryType::Product);
        $vertical->forceFill([
            'is_active' => true,
            'delivery_type' => DeliveryType::Both->value,
            'handler_key' => 'generic',
            'default_commission_slab_id' => $slab->id,
        ])->save();

        $marketplace = Category::query()->create([
            'super_category_id' => $vertical->id,
            'name' => 'Food',
            'slug' => 'food',
            'sort_order' => 0,
            'is_active' => true,
        ]);

        $this->category = Category::query()->create([
            'super_category_id' => $vertical->id,
            'parent_id' => $marketplace->id,
            'name' => 'Biryani',
            'slug' => 'biryani',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $owner = User::query()->create([
            'name' => 'Catalog Seller',
            'email' => 'catalog-seller@zooneone.test',
            'password' => 'password',
            'role' => UserRole::Seller,
            'is_active' => true,
        ]);

        $this->seller = Seller::query()->create([
            'user_id' => $owner->id,
            'super_category_id' => $vertical->id,
            'category_id' => $marketplace->id,
            'store_name' => 'Catalog Kitchen',
            'slug' => 'catalog-kitchen',
            'phone' => '9900110033',
            'address_line' => '2 Test Road',
            'city' => 'Pune',
            'state' => 'Maharashtra',
            'pincode' => '411001',
            'lat' => '18.5204303',
            'lng' => '73.8567437',
            'zone_radius_km' => '5.00',
            'delivery_type' => DeliveryType::Seller->value,
        ]);
    }

    public function test_a_new_item_is_a_draft_priced_in_paise(): void
    {
        $item = $this->makeItem(['price_rupees' => '249.50']);

        $this->assertSame(ItemStatus::Draft, $item->status);
        $this->assertSame(24950, $item->price_paise);
        $this->assertSame("\u{20B9}249.50", $item->price()->format());
        $this->assertSame('biryani-family-pack', $item->slug);
    }

    public function test_an_item_sells_only_when_published_and_in_stock(): void
    {
        $item = $this->makeItem();

        $this->assertFalse($item->isSellable());
        $this->assertSame('Draft', $item->unavailableReason());

        $item = app(PublishOwnItemAction::class)->handle($item, $this->admin);

        $this->assertTrue($item->isSellable());
        $this->assertNull($item->unavailableReason());
        $this->assertSame($this->admin->id, $item->status_changed_by);

        $this->assertFalse(app(ToggleStockAction::class)->handle($item, false)->isSellable());
    }

    public function test_an_earlier_admin_withdrawal_outlives_the_sellers_own_stock_toggle(): void
    {
        $item = app(PublishOwnItemAction::class)->handle($this->makeItem(), $this->admin);
        // A withdrawal made before admin listing management was removed (12-12-2026).
        $item->forceFill(['is_stock_blocked' => true])->save();

        $this->assertFalse($item->isSellable());
        $this->assertSame('Withdrawn by admin', $item->unavailableReason());

        // The seller flipping their own flag back must not undo the block.
        $item = app(ToggleStockAction::class)->handle($item, true);

        $this->assertTrue($item->is_in_stock);
        $this->assertTrue($item->is_stock_blocked);
        $this->assertFalse($item->isSellable());
    }

    public function test_a_formerly_rejected_item_is_published_again_by_its_seller(): void
    {
        $item = app(PublishOwnItemAction::class)->handle($this->makeItem(), $this->admin);
        // Rejected under the old admin review (removed 12-12-2026, decision 9).
        $item->forceFill(['status' => ItemStatus::Rejected, 'status_reason' => 'No FSSAI licence on file.'])->save();
        $this->assertFalse($item->refresh()->isSellable());

        $item = app(PublishOwnItemAction::class)->handle($item, $this->admin);

        $this->assertSame(ItemStatus::Published, $item->status);
        $this->assertTrue($item->isSellable());
    }

    public function test_an_item_cannot_be_listed_under_another_verticals_category(): void
    {
        $otherVertical = SuperCategory::forType(SuperCategoryType::Service);

        $foreign = Category::query()->create([
            'super_category_id' => $otherVertical->id,
            'name' => 'Tablets',
            'slug' => 'tablets',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $this->expectException(InvalidArgumentException::class);

        $this->makeItem(['category_id' => $foreign->id]);
    }

    public function test_a_bulk_price_change_moves_only_the_selected_rows(): void
    {
        $raised = $this->makeItem(['price_rupees' => '100.00']);
        $untouched = $this->makeItem(['name' => 'Chicken Biryani', 'price_rupees' => '100.00']);

        $changed = app(AdjustItemPricesAction::class)->handle([$raised->id], 12.5);

        $this->assertSame(1, $changed);
        $this->assertSame(11250, $raised->refresh()->price_paise);
        $this->assertSame(10000, $untouched->refresh()->price_paise);
    }

    public function test_a_bulk_price_change_refuses_a_percentage_that_makes_no_sense(): void
    {
        $item = $this->makeItem();

        $this->expectException(InvalidArgumentException::class);

        app(AdjustItemPricesAction::class)->handle([$item->id], -100.0);
    }

    public function test_the_repository_counts_items_by_status(): void
    {
        $items = app(ItemRepositoryContract::class);

        $this->makeItem();
        $this->makeItem(['name' => 'Egg Biryani'])
            ->forceFill(['status' => ItemStatus::PendingReview->value])
            ->save();

        $this->assertSame(1, $items->countWithStatus(ItemStatus::Draft));
        $this->assertSame(0, $items->countsByStatus()[ItemStatus::Published->value]);
        $this->assertTrue($items->slugExists('biryani-family-pack', $this->seller->id));
        $this->assertFalse($items->slugExists('biryani-family-pack', $this->seller->id + 99));
    }

    public function test_a_category_holding_items_cannot_be_deleted(): void
    {
        $this->makeItem();

        $this->expectException(DeleteBlockedException::class);

        app(DeleteCategoryAction::class)->handle($this->category);
    }

    /** @param  array<string, mixed>  $overrides */
    private function makeItem(array $overrides = []): Item
    {
        return app(UpsertItemAction::class)->handle(ItemData::fromArray([
            'seller_id' => $this->seller->id,
            'category_id' => $this->category->id,
            'name' => 'Biryani Family Pack',
            'unit_label' => '1 kg',
            'price_rupees' => '249.00',
            ...$overrides,
        ]));
    }
}
