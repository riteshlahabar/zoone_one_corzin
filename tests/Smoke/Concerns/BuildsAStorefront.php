<?php

declare(strict_types=1);

namespace Tests\Smoke\Concerns;

use App\Actions\Catalog\Data\ItemData;
use App\Actions\Catalog\PublishOwnItemAction;
use App\Actions\Catalog\UpsertItemAction;
use App\Enums\DeliveryType;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Item;
use App\Models\Seller;
use App\Models\User;

/**
 * The fixture the public storefront screens need on top of
 * BuildsASellerStore: a moderator who can publish, one category to list items
 * under, and a second store that is still PENDING so a test can prove an
 * unapproved store never reaches a customer.
 *
 * Items go through the real UpsertItemAction and PublishOwnItemAction, so the
 * fixture cannot drift from the domain. Kept apart from the assertions so
 * neither file has two reasons to change.
 */
trait BuildsAStorefront
{
    private User $moderator;

    private Category $category;

    private Seller $pendingStore;

    /** Requires buildApprovedStore() to have run first — it owns $this->vertical. */
    private function buildStorefrontFixture(string $emailPrefix): void
    {
        $this->moderator = User::query()->create([
            'name' => 'Storefront Moderator',
            'email' => "{$emailPrefix}-moderator@zooneone.test",
            'password' => 'password',
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $this->category = Category::query()->create([
            'super_category_id' => $this->vertical->id,
            'parent_id' => $this->marketplaceCategory->id,
            'name' => 'Biryani',
            'slug' => 'biryani',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $this->pendingStore = $this->makePendingStore($emailPrefix);
    }

    private function makeStorefrontItem(Seller $seller, string $name, bool $publish): Item
    {
        $item = app(UpsertItemAction::class)->handle(ItemData::fromArray([
            'seller_id' => $seller->id,
            'category_id' => $this->category->id,
            'name' => $name,
            'unit_label' => '1 kg',
            'price_rupees' => '249.00',
        ]));

        return $publish
            ? app(PublishOwnItemAction::class)->handle($item, $this->moderator)
            : $item;
    }

    private function makePendingStore(string $emailPrefix): Seller
    {
        $owner = User::query()->create([
            'name' => 'Waiting Seller',
            'email' => "{$emailPrefix}-waiting@zooneone.test",
            'password' => 'password',
            'role' => UserRole::Seller,
            'is_active' => true,
        ]);

        return Seller::query()->create([
            'user_id' => $owner->id,
            'super_category_id' => $this->vertical->id,
            'category_id' => $this->marketplaceCategory->id,
            'store_name' => 'Not Yet Approved Store',
            'slug' => 'not-yet-approved-store',
            'phone' => '9900110099',
            'address_line' => '9 Waiting Road',
            'city' => 'Pune',
            'state' => 'Maharashtra',
            'pincode' => '411001',
            'lat' => '18.5204303',
            'lng' => '73.8567437',
            'zone_radius_km' => '5.00',
            'delivery_type' => DeliveryType::Seller->value,
        ]);
    }
}
