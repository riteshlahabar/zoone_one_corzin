<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A seller's own shelves — "Starters", "AC repair" — one level, per kind.
 * Each links to one admin category, which items inherit as category_id so
 * the storefront listing, commission and GST keep reading the admin tree.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seller_categories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 10);
            $table->string('name', 50);
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['seller_id', 'kind', 'name']);
        });

        Schema::table('items', function (Blueprint $table): void {
            $table->foreignId('seller_category_id')->nullable()->after('category_id')
                ->constrained('seller_categories')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('items', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('seller_category_id');
        });

        Schema::dropIfExists('seller_categories');
    }
};
