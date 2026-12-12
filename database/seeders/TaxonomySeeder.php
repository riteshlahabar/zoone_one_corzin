<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\CommissionSlab;
use App\Support\IstDate;
use Illuminate\Database\Seeder;

/**
 * The platform default commission slab (every business type). Admin creates
 * the marketplace categories, each with its business type.
 */
class TaxonomySeeder extends Seeder
{
    public function run(): void
    {
        CommissionSlab::query()->updateOrCreate(
            ['name' => 'Platform default'],
            [
                'business_type' => null,
                'seller_id' => null,
                'rate_bps' => 1000, // 10.00%
                'flat_fee_paise' => 0,
                'effective_from' => IstDate::today(),
                'is_active' => true,
            ],
        );
    }
}
