<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Plan coupons (16-12-2026): ZooneOne's discount for a seller on a
 * subscription plan. Nothing to do with `coupons`, a store's own discount for
 * its customers.
 *
 * - subscription_coupons: the code, what it takes off, its days and limits.
 *   starts_on / ends_on are whole IST days, both included.
 * - subscription_coupon_plans: the chosen plans. Read only when
 *   applies_to_all_plans is false, so deleting the last chosen plan never
 *   turns a coupon into one for every plan.
 * - subscription_coupon_redemptions: one row per plan really paid with a
 *   coupon. The amounts live on the subscription, so they exist once.
 * - seller_subscriptions: which coupon, with its code and discount as they
 *   were when the price was agreed. `price` stays what the store paid;
 *   price + coupon_discount is the plan's own price. coupon_held_until keeps
 *   one use for a store that is paying right now.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_coupons', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('title', 80);
            $table->string('type', 10);
            $table->unsignedTinyInteger('percent_off')->nullable();
            $table->decimal('max_discount', 12, 2)->nullable();
            $table->decimal('flat_off', 12, 2)->nullable();
            $table->boolean('applies_to_all_plans')->default(true);
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->unsignedInteger('usage_limit')->nullable();
            $table->unsignedSmallInteger('per_seller_limit')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('subscription_coupon_plans', function (Blueprint $table): void {
            $table->foreignId('subscription_coupon_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subscription_plan_id')->constrained()->cascadeOnDelete();
            $table->primary(['subscription_coupon_id', 'subscription_plan_id']);
        });

        Schema::create('subscription_coupon_redemptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('subscription_coupon_id')->constrained()->restrictOnDelete();
            // Unique: a repeated gateway callback can never count a use twice.
            $table->foreignId('seller_subscription_id')->unique()->constrained()->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::table('seller_subscriptions', function (Blueprint $table): void {
            $table->foreignId('subscription_coupon_id')->nullable()->after('price')->constrained()->nullOnDelete();
            $table->string('coupon_code', 20)->nullable()->after('subscription_coupon_id');
            $table->decimal('coupon_discount', 12, 2)->nullable()->after('coupon_code');
            $table->timestamp('coupon_held_until')->nullable()->after('coupon_discount');
        });
    }

    public function down(): void
    {
        Schema::table('seller_subscriptions', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('subscription_coupon_id');
        });

        Schema::table('seller_subscriptions', function (Blueprint $table): void {
            $table->dropColumn(['coupon_code', 'coupon_discount', 'coupon_held_until']);
        });

        Schema::dropIfExists('subscription_coupon_redemptions');
        Schema::dropIfExists('subscription_coupon_plans');
        Schema::dropIfExists('subscription_coupons');
    }
};
