<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Catalog\AdjustItemPricesAction;
use App\Actions\Catalog\BlockItemStockAction;
use App\Actions\Catalog\Data\ItemData;
use App\Actions\Catalog\DeleteCategoryAction;
use App\Actions\Catalog\PublishItemAction;
use App\Actions\Catalog\RejectItemAction;
use App\Actions\Catalog\ToggleStockAction;
use App\Actions\Catalog\UpsertItemAction;
use App\Enums\DeliveryType;
use App\Enums\DisplayMode;
use App\Enums\ItemStatus;
use App\Enums\UserRole;
use App\Exceptions\DeleteBlockedException;
use App\Exceptions\ItemTransitionDeniedException;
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

        $vertical = SuperCategory::query()->create([
            'name' => 'Food',
            'slug' => 'food',
            'icon' => 'home',
            'sort_order' => 1,
            'is_active' => true,
            'display_mode' => DisplayMode::SellerFirst->value,
            'delivery_type' => DeliveryType::Both->value,
            'handler_key' => 'generic',
            'default_commission_slab_id' => $slab->id,
        ]);

        $this->category = Category::query()->create([
            'super_category_id' => $vertical->id,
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

        $item = app(PublishItemAction::class)->handle($item, $this->admin);

        $this->assertTrue($item->isSellable());
        $this->assertNull($item->unavailableReason());
        $this->assertSame($this->admin->id, $item->status_changed_by);

        $this->assertFalse(app(ToggleStockAction::class)->handle($item, false)->isSellable());
    }

    public function test_an_admin_block_outlives_the_sellers_own_stock_toggle(): void
    {
        $item = app(PublishItemAction::class)->handle($this->makeItem(), $this->admin);
        $item = app(BlockItemStockAction::class)->handle($item);

        $this->assertFalse($item->isSellable());
        $this->assertSame('Withdrawn by admin', $item->unavailableReason());

        // The seller flipping their own flag back must not undo the block.
        $item = app(ToggleStockAction::class)->handle($item, true);

        $this->assertTrue($item->is_in_stock);
        $this->assertTrue($item->is_stock_blocked);
        $this->assertFalse($item->isSellable());

        // Only admin releases it, and the item is still published underneath.
        $this->assertTrue(app(BlockItemStockAction::class)->handle($item, false)->isSellable());
    }

    public function test_a_draft_item_cannot_be_rejected_before_it_is_submitted(): void
    {
        $this->expectException(ItemTransitionDeniedException::class);

        // Draft may go to PendingReview or Published, never straight to Rejected.
        app(RejectItemAction::class)->handle($this->makeItem(), 'Too soon.', $this->admin);
    }

    public function test_a_rejection_keeps_the_reason_the_seller_is_shown(): void
    {
        $item = app(PublishItemAction::class)->handle($this->makeItem(), $this->admin);

        $item = app(RejectItemAction::class)->handle($item, '  No FSSAI licence on file.  ', $this->admin);

        $this->assertSame(ItemStatus::Rejected, $item->status);
        $this->assertSame('No FSSAI licence on file.', $item->status_reason);
        $this->assertFalse($item->isSellable());
    }

    public function test_an_item_cannot_be_listed_under_another_verticals_category(): void
    {
        $otherVertical = SuperCategory::query()->create([
            'name' => 'Medicine',
            'slug' => 'medicine',
            'icon' => 'activity',
            'sort_order' => 2,
            'is_active' => true,
            'display_mode' => DisplayMode::SearchFirst->value,
            'delivery_type' => DeliveryType::Seller->value,
            'handler_key' => 'generic',
            'default_commission_slab_id' => CommissionSlab::query()->firstOrFail()->id,
        ]);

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

    public function test_the_repository_counts_the_moderation_queue(): void
    {
        $items = app(ItemRepositoryContract::class);

        $this->makeItem();
        $this->makeItem(['name' => 'Egg Biryani'])
            ->forceFill(['status' => ItemStatus::PendingReview->value])
            ->save();

        $this->assertSame(1, $items->pendingReviewCount());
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
