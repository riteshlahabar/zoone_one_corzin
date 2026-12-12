<?php

declare(strict_types=1);

namespace Tests\Smoke\Concerns;

use App\Enums\DeliveryType;
use App\Enums\UserRole;
use App\Models\Seller;
use App\Models\User;

/** A second, unapproved store in the same super-category — the IDOR target. */
trait BuildsARivalStore
{
    private function rivalStore(string $slug = 'rival-cats'): Seller
    {
        $user = User::query()->create([
            'name' => 'Rival', 'email' => $slug.'@zooneone.test', 'password' => 'password',
            'role' => UserRole::Seller, 'is_active' => true,
        ]);

        return Seller::query()->create([
            'user_id' => $user->id, 'super_category_id' => $this->vertical->id, 'category_id' => $this->marketplaceCategory->id,
            'store_name' => 'Rival Store', 'slug' => $slug, 'phone' => '9900110077',
            'address_line' => '2 Test Road', 'city' => 'Pune', 'state' => 'Maharashtra',
            'pincode' => '411001', 'lat' => '18.52', 'lng' => '73.85', 'zone_radius_km' => '5.00',
            'delivery_type' => DeliveryType::Seller->value,
        ]);
    }
}
