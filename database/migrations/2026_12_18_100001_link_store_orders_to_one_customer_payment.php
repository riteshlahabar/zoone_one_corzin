<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Consolidated requirements 7.3 (approved change 1): the store orders of one
 * customer checkout share a checkout_reference, and their per-order payment
 * rows share one gateway order. A booking can be paid online too, so a payment
 * row points at an order or at a booking.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->string('checkout_reference', 32)->nullable()->after('order_number')->index();
        });

        Schema::table('payments', function (Blueprint $table): void {
            $table->unsignedBigInteger('order_id')->nullable()->change();
            $table->foreignId('booking_id')->nullable()->after('order_id')->constrained()->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->dropForeign(['booking_id']);
            $table->dropColumn('booking_id');
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->dropIndex(['checkout_reference']);
            $table->dropColumn('checkout_reference');
        });
    }
};
