<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Review moderation, decided 09-12-2026: 4★ and up are published at once,
 * 1–3★ wait for an admin, and an admin hides a review only with a reason.
 * Rows written before this column existed were already public, so they
 * default to published.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reviews', function (Blueprint $table): void {
            $table->string('status', 20)->default('published')->after('body');
            $table->string('hide_reason', 30)->nullable()->after('status');
            $table->timestamp('moderated_at')->nullable()->after('hide_reason');
            $table->foreignId('moderated_by')->nullable()->after('moderated_at')
                ->constrained('users')->nullOnDelete();

            // Public averages and lists read published rows only.
            $table->index(['seller_id', 'status', 'rating'], 'reviews_seller_status_rating_index');
            $table->index(['item_id', 'status'], 'reviews_item_status_index');
            // The admin queue: pending first, newest first.
            $table->index(['status', 'id'], 'reviews_status_id_index');
        });
    }

    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table): void {
            $table->dropIndex('reviews_seller_status_rating_index');
            $table->dropIndex('reviews_item_status_index');
            $table->dropIndex('reviews_status_id_index');
            $table->dropConstrainedForeignId('moderated_by');
            $table->dropColumn(['status', 'hide_reason', 'moderated_at']);
        });
    }
};
