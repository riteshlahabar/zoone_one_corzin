<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The services a customer added, kept until they are booked or removed.
 *
 * No price, name or shop is copied: all are the service's own, read when the
 * list is shown. Rows are read by id, which is the order they were added in.
 *
 * Both parents cascade, as cart_lines does with its item: a cart is not
 * history worth protecting.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cart_services', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            // Added twice is once, and the customer's list read in one index.
            $table->unique(['customer_id', 'item_id'], 'cart_services_customer_item_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cart_services');
    }
};
