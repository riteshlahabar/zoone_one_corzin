<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Verticals as data, not as a PHP enum. Behaviour comes from these columns
 * plus handler_key, so admin adds a vertical without a deploy.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('super_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->string('slug', 140)->unique();
            $table->string('icon', 80);
            $table->string('accent_colour', 7)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);

            // Behaviour configuration read by the storefront and the fulfilment layer.
            $table->string('display_mode', 20);
            $table->string('delivery_type', 10);
            $table->boolean('requires_prescription')->default(false);
            $table->boolean('allows_subscription')->default(false);
            $table->unsignedInteger('min_order_paise')->default(0);
            $table->string('handler_key', 60)->default('generic');

            // FK added in 000008; the two tables reference each other.
            $table->unsignedBigInteger('default_commission_slab_id')->nullable();

            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('super_categories');
    }
};
