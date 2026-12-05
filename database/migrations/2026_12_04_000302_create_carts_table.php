<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One cart per customer per store.
 *
 * A marketplace basket spanning two stores is two carts, because acceptance,
 * delivery and payout are all per store — the same reason an order is never
 * shared. Checkout places one cart at a time.
 *
 * No totals here. Price and availability are read from the catalog every time
 * the cart is priced, so a cart can never quote yesterday's price.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('carts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();

            $table->timestamps();

            // The lookup every cart action starts from, and the rule itself:
            // a customer cannot end up with two carts at one store.
            $table->unique(['customer_id', 'seller_id'], 'carts_customer_seller_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('carts');
    }
};
