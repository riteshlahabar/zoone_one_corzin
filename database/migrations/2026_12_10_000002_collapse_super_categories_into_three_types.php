<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * DESTRUCTIVE: folds every old vertical into Product or Services, then deletes
 * the old rows. A vertical with display_mode=service goes to Services, every
 * other one to Product. Back up production before running. Not reversible.
 */
return new class extends Migration
{
    private const ROWS = [
        'product' => ['Product', 'product', 'ecommerce', 1, 'item-first'],
        'service' => ['Services', 'services', 'support-ticket', 2, 'service'],
        'both' => ['Both', 'both', 'charts', 3, 'item-first'],
    ];

    public function up(): void
    {
        DB::transaction(function (): void {
            $old = DB::table('super_categories')->whereNull('type')->get();
            $slabId = $old->firstWhere('default_commission_slab_id', '!=', null)?->default_commission_slab_id;
            $targets = [];

            foreach (self::ROWS as $type => $row) {
                $targets[$type] = $this->createTypedRow($type, $row, $slabId);
            }

            foreach ($old as $vertical) {
                $isService = $vertical->display_mode === 'service';
                $this->moveVertical((int) $vertical->id, $targets[$isService ? 'service' : 'product'], $isService);
            }

            DB::table('super_categories')->whereIn('id', $old->pluck('id'))->delete();
        });
    }

    public function down(): void
    {
        // Old verticals are deleted; there is nothing to restore them from.
    }

    /** @param  array{0: string, 1: string, 2: string, 3: int, 4: string}  $row */
    private function createTypedRow(string $type, array $row, mixed $slabId): int
    {
        [$name, $slug, $icon, $sort, $mode] = $row;

        // Free the slug if an old, untyped vertical already uses it.
        DB::table('super_categories')->whereNull('type')->where('slug', $slug)
            ->update(['slug' => $slug.'-legacy']);

        $now = now();

        return (int) DB::table('super_categories')->insertGetId([
            'type' => $type, 'name' => $name, 'slug' => $slug, 'icon' => $icon,
            'sort_order' => $sort, 'is_active' => true, 'display_mode' => $mode,
            'delivery_type' => 'both', 'default_commission_slab_id' => $slabId,
            'created_at' => $now, 'updated_at' => $now,
        ]);
    }

    private function moveVertical(int $fromId, int $toId, bool $isService): void
    {
        $categories = DB::table('categories')->where('super_category_id', $fromId)->orderBy('id')->get();

        foreach ($categories as $category) {
            DB::table('categories')->where('id', $category->id)->update([
                'super_category_id' => $toId,
                'slug' => $this->freeSlug($toId, (string) $category->slug),
            ]);
        }

        DB::table('sellers')->where('super_category_id', $fromId)->update(['super_category_id' => $toId]);
        DB::table('commission_slabs')->where('super_category_id', $fromId)->update(['super_category_id' => $toId]);

        if ($isService && $categories->isNotEmpty()) {
            $serviceIds = DB::table('items')->whereIn('category_id', $categories->pluck('id'))->pluck('id');
            DB::table('items')->whereIn('id', $serviceIds)->update(['kind' => 'service']);
            DB::table('items')->whereIn('parent_item_id', $serviceIds)->update(['kind' => 'service']);
        }
    }

    /** The slug, suffixed -2, -3… until unique inside the target super-category. */
    private function freeSlug(int $superCategoryId, string $slug): string
    {
        $candidate = $slug;

        for ($n = 2; DB::table('categories')->where('super_category_id', $superCategoryId)->where('slug', $candidate)->exists(); $n++) {
            $candidate = $slug.'-'.$n;
        }

        return $candidate;
    }
};
