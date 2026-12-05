<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A quantity against an item, and nothing else.
 *
 * No price column on purpose: the line is priced from the item when the cart
 * is read, and snapshotted onto order_lines only at placement. A price stored
 * here would be a second truth that silently goes stale.
 *
 * item_id cascades: deleting an item is already blocked once it has been
 * ordered, and a cart is not history worth protecting.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cart_lines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('cart_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();

            $table->unsignedSmallInteger('quantity');

            $table->timestamps();

            // Adding the same item again raises its quantity, never a second row.
            $table->unique(['cart_id', 'item_id'], 'cart_lines_item_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cart_lines');
    }
};
