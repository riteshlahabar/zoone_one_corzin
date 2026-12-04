<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\DeliveryType;
use App\Enums\DisplayMode;
use App\Models\CommissionSlab;
use App\Models\SuperCategory;
use App\Support\IstDate;
use Illuminate\Database\Seeder;

/**
 * Seed data, not a fixed list. These five verticals are rows an admin can edit,
 * rename or deactivate from the panel — nothing in the code depends on them.
 */
class TaxonomySeeder extends Seeder
{
    public function run(): void
    {
        $slab = CommissionSlab::query()->updateOrCreate(
            ['name' => 'Platform default'],
            [
                'super_category_id' => null,
                'seller_id' => null,
                'rate_bps' => 1000, // 10.00%
                'flat_fee_paise' => 0,
                'effective_from' => IstDate::today(),
                'is_active' => true,
            ],
        );

        $verticals = [
            ['Food', 'food', 'home', DisplayMode::SellerFirst, DeliveryType::Both, 9900, false, false],
            ['Medicine', 'medicine', 'support-ticket', DisplayMode::SearchFirst, DeliveryType::Seller, 0, true, false],
            ['Products', 'products', 'ecommerce', DisplayMode::ItemFirst, DeliveryType::Both, 0, false, false],
            ['Stationery', 'stationery', 'form', DisplayMode::ItemFirst, DeliveryType::Both, 0, false, false],
            ['Water', 'water', 'charts', DisplayMode::SkuList, DeliveryType::Seller, 0, false, true],
        ];

        foreach ($verticals as $index => [$name, $slug, $icon, $mode, $delivery, $minOrder, $rx, $subscription]) {
            SuperCategory::query()->updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $name,
                    'icon' => $icon,
                    'sort_order' => $index + 1,
                    'is_active' => true,
                    'display_mode' => $mode->value,
                    'delivery_type' => $delivery->value,
                    'requires_prescription' => $rx,
                    'allows_subscription' => $subscription,
                    'min_order_paise' => $minOrder,
                    'handler_key' => 'generic',
                    'default_commission_slab_id' => $slab->id,
                ],
            );
        }
    }
}
