<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One marketplace category per seller (rules 9–10, 13-12-2026).
 *
 * Replaces the category_seller pivot with sellers.category_id. Each seller
 * keeps the top-level category it already had: a linked subcategory counts as
 * its parent, and where several remain, the one holding most of the seller's
 * items wins (lowest id on a tie). The pivot is then dropped.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sellers', function (Blueprint $table): void {
            $table->foreignId('category_id')->nullable()->after('super_category_id')
                ->constrained('categories')->restrictOnDelete();
        });

        $links = DB::table('category_seller')
            ->join('categories', 'categories.id', '=', 'category_seller.category_id')
            ->select('category_seller.seller_id', DB::raw('COALESCE(categories.parent_id, categories.id) as root_id'))
            ->get()
            ->groupBy('seller_id');

        foreach ($links as $sellerId => $rows) {
            $roots = $rows->pluck('root_id')->map(fn ($id): int => (int) $id)->unique()->sort()->values();

            DB::table('sellers')->where('id', $sellerId)->update([
                'category_id' => $roots->count() === 1 ? $roots->first() : $this->busiestRoot((int) $sellerId, $roots->all()),
            ]);
        }

        Schema::dropIfExists('category_seller');
    }

    public function down(): void
    {
        Schema::create('category_seller', function (Blueprint $table): void {
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->primary(['seller_id', 'category_id']);
        });

        DB::table('sellers')->whereNotNull('category_id')->orderBy('id')
            ->each(fn ($seller) => DB::table('category_seller')->insert([
                'seller_id' => $seller->id,
                'category_id' => $seller->category_id,
            ]));

        Schema::table('sellers', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('category_id');
        });
    }

    /** @param  list<int>  $roots  sorted ascending */
    private function busiestRoot(int $sellerId, array $roots): int
    {
        $best = $roots[0];
        $bestCount = -1;

        foreach ($roots as $rootId) {
            $count = DB::table('items')
                ->join('categories', 'categories.id', '=', 'items.category_id')
                ->where('items.seller_id', $sellerId)
                ->where(fn ($q) => $q->where('categories.id', $rootId)->orWhere('categories.parent_id', $rootId))
                ->count();

            if ($count > $bestCount) {
                [$best, $bestCount] = [$rootId, $count];
            }
        }

        return $best;
    }
};
