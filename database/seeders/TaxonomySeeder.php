<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\DeliveryType;
use App\Enums\DisplayMode;
use App\Enums\SuperCategoryType;
use App\Models\CommissionSlab;
use App\Models\SuperCategory;
use App\Support\IstDate;
use Illuminate\Database\Seeder;

/**
 * The three fixed super-categories — Product, Services, Both — keyed by type,
 * plus the platform default commission slab. Admin creates categories under
 * them; there are no other verticals.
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

        $rows = [
            [SuperCategoryType::Product, 'product', 'ecommerce', DisplayMode::ItemFirst],
            [SuperCategoryType::Service, 'services', 'support-ticket', DisplayMode::Service],
            [SuperCategoryType::Both, 'both', 'charts', DisplayMode::ItemFirst],
        ];

        foreach ($rows as $index => [$type, $slug, $icon, $mode]) {
            SuperCategory::query()->updateOrCreate(
                ['type' => $type->value],
                [
                    'name' => $type->label(),
                    'slug' => $slug,
                    'icon' => $icon,
                    'sort_order' => $index + 1,
                    'is_active' => true,
                    'display_mode' => $mode->value,
                    'delivery_type' => DeliveryType::Both->value,
                    'handler_key' => 'generic',
                    'default_commission_slab_id' => $slab->id,
                ],
            );
        }
    }
}
