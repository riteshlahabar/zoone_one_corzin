<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Models\CommissionSlab;
use Database\Seeders\TaxonomySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The seeder gives a fresh install its platform-wide default commission
 * (every business type) and nothing else: admin creates the marketplace
 * categories, each with its business type (decision #49).
 */
final class TaxonomySeederSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_seeds_one_platform_wide_default_slab(): void
    {
        $this->seed(TaxonomySeeder::class);
        $this->seed(TaxonomySeeder::class);

        $slab = CommissionSlab::query()->sole();
        $this->assertSame('Platform default', $slab->name);
        $this->assertNull($slab->business_type, 'Every business type.');
        $this->assertNull($slab->seller_id);
        $this->assertSame(1000, (int) $slab->rate_bps);
    }
}
