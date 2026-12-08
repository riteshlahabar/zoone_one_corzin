<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A service is an `items` row; its packages are child `items` rows (screen 2
 * decision, 05-12-2026). One table, no `services` table.
 *
 * parent_item_id   — null on a service or a product, set on a package. Every
 *                    public catalog query excludes children through
 *                    Item::sellable(), so a package never lists on its own.
 * compare_at_*     — the struck-through price. The "25% OFF" badge is computed
 *                    from the pair and never stored.
 * duration_*       — per package. The slot calendar blocks the max.
 * serves_at_*      — on the service: whether the provider visits, is visited,
 *                    or both. The booking form only offers what is set.
 * visit_fee_paise  — on the service: charged only on an at-your-location visit.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('items', function (Blueprint $table): void {
            $table->foreignId('parent_item_id')->nullable()->after('category_id')
                ->constrained('items')->cascadeOnDelete();
            $table->unsignedInteger('compare_at_price_paise')->nullable()->after('price_paise');
            $table->unsignedSmallInteger('duration_min_minutes')->nullable()->after('compare_at_price_paise');
            $table->unsignedSmallInteger('duration_max_minutes')->nullable()->after('duration_min_minutes');
            $table->boolean('serves_at_customer')->default(true)->after('duration_max_minutes');
            $table->boolean('serves_at_provider')->default(false)->after('serves_at_customer');
            $table->unsignedInteger('visit_fee_paise')->default(0)->after('serves_at_provider');

            $table->index(['parent_item_id', 'status'], 'items_parent_status_index');
        });
    }

    public function down(): void
    {
        Schema::table('items', function (Blueprint $table): void {
            $table->dropIndex('items_parent_status_index');
            $table->dropConstrainedForeignId('parent_item_id');
            $table->dropColumn([
                'compare_at_price_paise', 'duration_min_minutes', 'duration_max_minutes',
                'serves_at_customer', 'serves_at_provider', 'visit_fee_paise',
            ]);
        });
    }
};
