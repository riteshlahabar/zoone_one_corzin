<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Gives every existing store one seller category per admin category (and
 * kind) its items already use, named after that admin category, and points
 * the items at it. The admin category is also recorded in category_seller,
 * so the new category's link is one of the store's own registered ones.
 *
 * Idempotent: a store/kind/admin-category that already has a seller
 * category is reused, and only items still without one are touched.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $groups = DB::table('items')
                ->select('seller_id', 'category_id', 'kind')
                ->whereNull('seller_category_id')
                ->distinct()
                ->orderBy('seller_id')
                ->get();

            foreach ($groups as $group) {
                $this->backfill((int) $group->seller_id, (int) $group->category_id, (string) $group->kind);
            }
        });
    }

    public function down(): void
    {
        DB::table('items')->update(['seller_category_id' => null]);
        DB::table('seller_categories')->delete();
    }

    private function backfill(int $sellerId, int $categoryId, string $kind): void
    {
        $id = DB::table('seller_categories')
            ->where(['seller_id' => $sellerId, 'kind' => $kind, 'category_id' => $categoryId])
            ->value('id') ?? $this->create($sellerId, $categoryId, $kind);

        DB::table('items')
            ->where(['seller_id' => $sellerId, 'category_id' => $categoryId, 'kind' => $kind])
            ->whereNull('seller_category_id')
            ->update(['seller_category_id' => $id]);

        DB::table('category_seller')->insertOrIgnore(['seller_id' => $sellerId, 'category_id' => $categoryId]);
    }

    private function create(int $sellerId, int $categoryId, string $kind): int
    {
        $base = Str::limit((string) DB::table('categories')->where('id', $categoryId)->value('name'), 44, '');
        $base = $base !== '' ? $base : 'General';
        $name = $base;

        // Two admin categories with one name: the second gets a suffix.
        for ($n = 2; DB::table('seller_categories')
            ->where(['seller_id' => $sellerId, 'kind' => $kind, 'name' => $name])->exists(); $n++) {
            $name = $base.' ('.$n.')';
        }

        $now = now();

        return (int) DB::table('seller_categories')->insertGetId([
            'seller_id' => $sellerId, 'kind' => $kind, 'name' => $name, 'category_id' => $categoryId,
            'sort_order' => 0, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
        ]);
    }
};
