<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Products are filed under an admin subcategory of the seller's category
 * (rules 11–12, 13-12-2026). Seller-created categories are removed.
 *
 * Any item (variants and packages included) not yet under a subcategory of
 * its seller's category goes back to Draft, hidden from customers until the
 * seller picks a subcategory. Rejected items stay rejected. Then
 * items.seller_category_id and the seller_categories table are dropped.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('items')
            ->whereIn('status', ['published', 'pending_review'])
            ->whereNotExists(fn ($q) => $q->select(DB::raw(1))
                ->from('categories')
                ->join('sellers', 'sellers.category_id', '=', 'categories.parent_id')
                ->whereColumn('categories.id', 'items.category_id')
                ->whereColumn('sellers.id', 'items.seller_id'))
            ->update(['status' => 'draft']);

        Schema::table('items', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('seller_category_id');
        });

        Schema::dropIfExists('seller_categories');
    }

    public function down(): void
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
};
