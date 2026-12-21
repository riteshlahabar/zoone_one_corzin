<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * How many visitors, guests included, opened each item's page on each day.
 *
 * One row per (item, day) and nothing about who looked. CountItemViewAction
 * adds to it; `item-views:prune` drops the days no ranking reads any more.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('item_daily_views', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->date('viewed_on');
            $table->unsignedInteger('views')->default(0);

            $table->unique(['item_id', 'viewed_on'], 'item_daily_views_item_day_unique');
            // The ranking adds up the last 30 days, and the nightly prune
            // deletes by day: this index covers both.
            $table->index(['viewed_on', 'item_id', 'views'], 'item_daily_views_window_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_daily_views');
    }
};
