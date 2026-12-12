<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Dynamic attributes (points 14, 16, 49): the admin defines attributes per
 * marketplace subcategory; a listing (product, food item, service or a
 * variation row) stores its values. A dropdown or multiple-selection value
 * points at an option, so an option in use cannot silently disappear.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attributes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('name', 60);
            $table->string('input_type', 16);
            $table->boolean('is_required')->default(false);
            $table->boolean('is_variation')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['category_id', 'name']);
        });

        Schema::create('attribute_options', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('attribute_id')->constrained()->cascadeOnDelete();
            $table->string('value', 100);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['attribute_id', 'value']);
        });

        Schema::create('item_attribute_values', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('attribute_id')->constrained()->restrictOnDelete();
            $table->foreignId('attribute_option_id')->nullable()->constrained()->restrictOnDelete();
            $table->text('value')->nullable();

            $table->index(['item_id', 'attribute_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_attribute_values');
        Schema::dropIfExists('attribute_options');
        Schema::dropIfExists('attributes');
    }
};
