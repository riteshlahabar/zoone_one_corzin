<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A customer also reviews the shop, once per order or booking (owner, 21-12-2026).
 *
 * A shop review is a reviews row without an item. MySQL treats NULLs as
 * distinct, so the (customer, order, item) index cannot hold it to one:
 * store_review_key ("order-12", "booking-5") does, and stays null on a product
 * or service review. A booking now takes two rows, so its unique index gains
 * the item: still one service review each.
 *
 * down() deletes the shop reviews, because the old shape has no place for them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reviews', function (Blueprint $table): void {
            $table->string('store_review_key', 40)->nullable()->after('item_id');
            $table->unique('store_review_key', 'reviews_store_key_unique');
            $table->unique(['booking_id', 'item_id'], 'reviews_booking_item_unique');
        });
        // After its replacement: MySQL will not drop an index a foreign key still needs.
        Schema::table('reviews', function (Blueprint $table): void {
            $table->dropUnique('reviews_booking_unique');
        });
    }

    public function down(): void
    {
        DB::table('reviews')->whereNotNull('store_review_key')->delete();

        Schema::table('reviews', function (Blueprint $table): void {
            $table->unique('booking_id', 'reviews_booking_unique');
        });
        Schema::table('reviews', function (Blueprint $table): void {
            $table->dropUnique('reviews_booking_item_unique');
            $table->dropUnique('reviews_store_key_unique');
            $table->dropColumn('store_review_key');
        });
    }
};
