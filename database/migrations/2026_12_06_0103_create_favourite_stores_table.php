<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Stores a customer marked as a favourite — the Favourite Stores screen.
 *
 * Same shape as wishlist_items, against sellers. Cascades on both sides for
 * the same reason: the row is a bookmark, not a record anyone audits.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('favourite_stores', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['customer_id', 'seller_id'], 'favourite_stores_customer_seller_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('favourite_stores');
    }
};
