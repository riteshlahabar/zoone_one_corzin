<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Items a customer saved for later — the My Wishlist screen.
 *
 * A pure join row: no price or name is copied, because a wishlist shows what
 * the item costs *now*. Both parents cascade: a saved pick has no meaning once
 * the account or the item is gone, and nothing reads the row afterwards.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wishlist_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            // One save per item, and the customer's list read in one index.
            $table->unique(['customer_id', 'item_id'], 'wishlist_items_customer_item_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wishlist_items');
    }
};
