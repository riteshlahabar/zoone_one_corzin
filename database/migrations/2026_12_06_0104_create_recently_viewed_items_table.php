<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Items a signed-in customer opened — the Recently Viewed screen.
 *
 * One row per (customer, item), with viewed_at moved forward on every visit,
 * so the table grows with the catalog a customer browses rather than with
 * every page view. RecordItemViewAction also trims each customer to the
 * newest RecentlyViewedItem::KEEP rows.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recently_viewed_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->timestamp('viewed_at');

            $table->unique(['customer_id', 'item_id'], 'recently_viewed_customer_item_unique');
            // The screen's default order: newest view first.
            $table->index(['customer_id', 'viewed_at'], 'recently_viewed_customer_time_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recently_viewed_items');
    }
};
