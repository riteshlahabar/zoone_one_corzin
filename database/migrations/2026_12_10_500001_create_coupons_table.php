<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Seller-funded coupons (10-12-2026). One store's code, valid only on that
 * store's basket. Money is paise; the percentage is a whole number 1–90.
 *
 * used_count is the live redemption counter, raised atomically at placement
 * and lowered when a cancelled or rejected order frees its redemption.
 * blocked_at is an admin deactivation for abuse: the seller cannot switch a
 * blocked coupon back on.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coupons', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->string('code', 20);
            $table->string('title', 80);
            $table->string('type', 10);
            // products | services | both — which basket or booking it may ride on.
            $table->string('applies_to', 10)->default('both');
            $table->unsignedTinyInteger('percent_off')->nullable();
            $table->unsignedInteger('max_discount_paise')->nullable();
            $table->unsignedInteger('flat_off_paise')->nullable();
            $table->unsignedInteger('min_order_paise')->default(0);
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->unsignedInteger('usage_limit')->nullable();
            $table->unsignedSmallInteger('per_customer_limit')->default(1);
            $table->boolean('first_order_only')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('used_count')->default(0);
            $table->timestamp('blocked_at')->nullable();
            $table->foreignId('blocked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['seller_id', 'code']);
            $table->index(['seller_id', 'is_active', 'ends_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coupons');
    }
};
