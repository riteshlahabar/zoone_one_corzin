<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\DisplayMode;
use App\Enums\SuperCategoryType;
use App\Models\CommissionSlab;
use App\Models\SuperCategory;
use Database\Seeders\TaxonomySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * TaxonomySeeder seeds exactly the three typed super-categories, keyed by
 * type, plus the platform default slab — and running it twice changes nothing.
 *
 *   php artisan test --filter=TaxonomySeederSmokeTest
 */
final class TaxonomySeederSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_seeds_exactly_the_three_typed_rows(): void
    {
        $this->seed(TaxonomySeeder::class);

        $rows = SuperCategory::query()->ordered()->get();

        $this->assertSame(
            [SuperCategoryType::Product, SuperCategoryType::Service, SuperCategoryType::Both],
            $rows->pluck('type')->all(),
        );
        $this->assertSame(['Product', 'Services', 'Both'], $rows->pluck('name')->all());
        $this->assertSame(['product', 'services', 'both'], $rows->pluck('slug')->all());
        $this->assertTrue($rows->every(fn (SuperCategory $row): bool => $row->is_active));
        $this->assertSame(DisplayMode::Service, SuperCategory::forType(SuperCategoryType::Service)->display_mode);
    }

    public function test_every_row_points_at_the_platform_default_slab(): void
    {
        $this->seed(TaxonomySeeder::class);

        $slab = CommissionSlab::query()->where('name', 'Platform default')->sole();

        $this->assertSame(1000, (int) $slab->rate_bps);
        $this->assertNull($slab->super_category_id);
        $this->assertSame(
            [$slab->id],
            SuperCategory::query()->pluck('default_commission_slab_id')->unique()->map(fn ($id) => (int) $id)->values()->all(),
        );
    }

    public function test_running_it_twice_is_idempotent(): void
    {
        $this->seed(TaxonomySeeder::class);
        SuperCategory::forType(SuperCategoryType::Product)->forceFill(['name' => 'Renamed'])->save();
        $this->seed(TaxonomySeeder::class);

        $this->assertSame(3, SuperCategory::query()->count());
        $this->assertSame(1, CommissionSlab::query()->where('name', 'Platform default')->count());
        $this->assertSame('Product', SuperCategory::forType(SuperCategoryType::Product)->name);
    }
}
