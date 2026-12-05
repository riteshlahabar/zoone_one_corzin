<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One sellable row in a seller's catalog.
 *
 * Stock is deliberately two booleans. is_in_stock is the seller's own shutter
 * for that line; is_stock_blocked is the admin force, which the seller cannot
 * clear. One flag could not express "admin has pulled this", which menu 4 needs.
 *
 * status_reason / status_changed_at / status_changed_by mirror the sellers table,
 * so moderation reads the same way on both screens.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_id')->constrained()->restrictOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();

            $table->string('name', 150);
            $table->string('slug', 160);
            $table->string('sku', 60)->nullable();
            $table->string('unit_label', 40);
            $table->text('description')->nullable();
            $table->string('image_path', 255)->nullable();

            $table->unsignedInteger('price_paise');

            $table->string('status', 16)->default('draft');
            $table->boolean('is_in_stock')->default(true);
            $table->boolean('is_stock_blocked')->default(false);

            $table->text('status_reason')->nullable();
            $table->timestamp('status_changed_at')->nullable();
            $table->foreignId('status_changed_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();

            // A slug identifies an item within its own store, not marketplace-wide.
            $table->unique(['seller_id', 'slug']);

            // Named explicitly: the generated names exceed MySQL's 64-char limit.
            $table->index(['status', 'created_at'], 'items_moderation_queue_index');
            $table->index(['seller_id', 'status', 'is_in_stock'], 'items_seller_stock_index');
            $table->index(['category_id', 'status'], 'items_category_status_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('items');
    }
};
