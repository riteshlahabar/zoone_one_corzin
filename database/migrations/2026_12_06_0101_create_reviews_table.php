<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One rating and write-up a customer left against one store.
 *
 * seller_id is stored even though it is reachable through the order, because
 * the read this table exists for is the store average on a provider card — a
 * list of cards must not join orders to find a rating.
 *
 * order_id and item_id are nullable so a service booking can be reviewed by
 * the same row shape once bookings exist. The services lane adds its own
 * nullable booking_id in its own migration; nothing here needs changing for
 * it. A row with all three null is refused by SubmitReviewAction, not by the
 * schema, because the rule names a subject rather than a column.
 *
 * Every parent is restrictOnDelete, the same as orders and items. That is not
 * only consistency: a cascade would let a store erase its own bad ratings by
 * deleting the item they were left against, and the average would rise.
 *
 * No status column. Nothing in the admin panel moderates a review, so a
 * column no screen can change would be a column that lies. Recorded in
 * docs/map/customer-reviews.md and flagged in docs/security-customer-reviews.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('customer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('seller_id')->constrained()->restrictOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('item_id')->nullable()->constrained()->restrictOnDelete();

            $table->unsignedTinyInteger('rating');
            $table->text('body');

            $table->timestamps();

            // The store average, and the only read another lane depends on.
            $table->index(['seller_id', 'rating'], 'reviews_seller_rating_index');

            // The customer's own list, newest first.
            $table->index('customer_id', 'reviews_customer_index');

            // One review per purchased line. MySQL treats NULLs as distinct, so
            // this constrains the product side only — which is the only side
            // that exists today.
            $table->unique(
                ['customer_id', 'order_id', 'item_id'],
                'reviews_customer_order_item_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
