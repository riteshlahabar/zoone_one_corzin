<?php

declare(strict_types=1);

namespace Tests\Smoke\Concerns;

use App\Actions\Seller\ApproveSellerAction;
use App\Enums\DeliveryType;
use App\Enums\SuperCategoryType;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\CommissionSlab;
use App\Models\Seller;
use App\Models\SuperCategory;
use App\Models\User;
use App\Support\IstDate;

/**
 * The fixture every seller-panel smoke test needs: one of the three fixed
 * super-categories (Product by default) given a ₹99 floor, a seller account,
 * its store, and approval granted through the real ApproveSellerAction so the
 * fixture cannot drift from the domain.
 *
 * Kept apart from the assertions so neither file has two reasons to change.
 */
trait BuildsASellerStore
{
    use VerifiesKyc;

    private User $owner;

    private Seller $store;

    private SuperCategory $vertical;

    /** The store's registered marketplace category; fixtures file items under its subcategories. */
    private Category $marketplaceCategory;

    private function buildApprovedStore(string $emailPrefix, SuperCategoryType $type = SuperCategoryType::Product): void
    {
        $slab = CommissionSlab::query()->create([
            'name' => 'Smoke default',
            'rate_bps' => 1000,
            'effective_from' => IstDate::today(),
            'is_active' => true,
        ]);

        $this->vertical = $this->typedVertical($type, $slab);

        $this->marketplaceCategory = Category::query()->create([
            'super_category_id' => $this->vertical->id,
            'name' => 'Marketplace '.$type->value,
            'slug' => 'marketplace-'.$type->value,
            'sort_order' => 0,
            'is_active' => true,
        ]);

        $this->owner = User::query()->create([
            'name' => 'Smoke Seller',
            'email' => "{$emailPrefix}-owner@zooneone.test",
            'password' => 'password',
            'role' => UserRole::Seller,
            'is_active' => true,
        ]);

        $this->store = Seller::query()->create([
            'user_id' => $this->owner->id,
            'super_category_id' => $this->vertical->id,
            'category_id' => $this->marketplaceCategory->id,
            'store_name' => 'Smoke Kitchen',
            'slug' => 'smoke-kitchen',
            'phone' => '9900110022',
            'address_line' => '1 Test Road',
            'city' => 'Pune',
            'state' => 'Maharashtra',
            'pincode' => '411001',
            'lat' => '18.5204303',
            'lng' => '73.8567437',
            'zone_radius_km' => '5.00',
            'delivery_type' => DeliveryType::Seller->value,
        ]);

        $admin = User::query()->create([
            'name' => 'Smoke Admin',
            'email' => "{$emailPrefix}-admin@zooneone.test",
            'password' => 'password',
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $this->giveVerifiedKyc($this->store);
        app(ApproveSellerAction::class)->handle($this->store, $admin);

        $this->store->refresh();
        $this->owner->refresh();
    }

    /**
     * The migration-seeded row for a type, given the ₹99 floor and the slab
     * the fixtures price against. Never a new vertical: there are only three.
     */
    private function typedVertical(SuperCategoryType $type, CommissionSlab $slab): SuperCategory
    {
        $vertical = SuperCategory::forType($type);

        $vertical->forceFill([
            'is_active' => true,
            'delivery_type' => DeliveryType::Both->value,
            'min_order_paise' => 9900,
            'handler_key' => 'generic',
            'default_commission_slab_id' => $slab->id,
        ])->save();

        return $vertical->refresh();
    }
}
