<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Market Yard: what a trader fills in. Every row belongs to one store
 * (`seller_id`) or to one nearby place the admin added (`place_id`), never both.
 *
 * `trader_products` is apart from `items` on purpose: nothing that sells,
 * searches or discounts items can ever see a trader's product.
 *
 * Prices are DECIMAL rupees, read as paise (StoresRupees); both empty means
 * "Ask for price". `photos` is the list of stored paths, cover first.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trader_details', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_id')->nullable()->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('place_id')->nullable()->unique()->constrained()->cascadeOnDelete();
            $table->string('supplier_type', 20);
            $table->string('market_name', 120)->nullable()->index();
            $table->unsignedSmallInteger('years_in_business')->nullable();
            $table->unsignedInteger('min_order_quantity')->nullable();
            $table->string('min_order_unit', 10)->nullable();
            // A place has its own WhatsApp column.
            $table->string('whatsapp', 20)->nullable();
            $table->json('supplies_to')->nullable();
            $table->string('price_validity', 150)->nullable();
            $table->string('payment_terms', 150)->nullable();
            $table->string('pickup_delivery', 150)->nullable();
            $table->string('packaging', 150)->nullable();
            $table->string('quality', 150)->nullable();
            // A place has its own place_photos.
            $table->json('photos')->nullable();
            $table->timestamps();
        });

        Schema::create('trader_deals_in', function (Blueprint $table): void {
            $table->foreignId('trader_detail_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->primary(['trader_detail_id', 'category_id']);
        });

        Schema::create('trader_products', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('place_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('photo_path')->nullable();
            $table->string('size_variety', 60)->nullable();
            $table->string('grade', 10);
            $table->decimal('price_from', 12, 2)->nullable();
            $table->decimal('price_to', 12, 2)->nullable();
            $table->string('price_unit', 10)->nullable();
            $table->string('stock', 10);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['seller_id', 'is_active'], 'trader_products_seller_index');
            $table->index(['place_id', 'is_active'], 'trader_products_place_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trader_products');
        Schema::dropIfExists('trader_deals_in');
        Schema::dropIfExists('trader_details');
    }
};
