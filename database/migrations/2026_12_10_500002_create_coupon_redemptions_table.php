<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per order or service booking that used a coupon. released_at is set
 * when the order is cancelled/rejected before delivery, or the booking is
 * cancelled/declined: a released row no longer counts towards the
 * per-customer limit, and coupons.used_count is lowered with it. Both links
 * are unique, so an order or booking redeems once.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coupon_redemptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('coupon_id')->constrained()->restrictOnDelete();
            // Exactly one of order_id / booking_id is set.
            $table->foreignId('order_id')->nullable()->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('booking_id')->nullable()->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('discount_paise');
            $table->timestamp('released_at')->nullable();
            $table->timestamps();

            $table->index(['coupon_id', 'customer_id', 'released_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coupon_redemptions');
    }
};
