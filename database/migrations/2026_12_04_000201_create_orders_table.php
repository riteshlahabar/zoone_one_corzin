<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One order against one store. A cart spanning two sellers becomes two orders,
 * because acceptance, dispatch and payout are all per store.
 *
 * The delivery address is snapshotted here, not an FK to an address book: a
 * customer editing a saved address must never rewrite where a past order went.
 * Both columns stay null for a pickup order.
 *
 * status_reason / status_changed_at / status_changed_by mirror sellers and
 * items, so every audit stamp in this schema reads the same way.
 *
 * No tax or discount column yet — TaxCalculator and Coupon/ are unbuilt, and a
 * zero column that nothing writes is worse than a later migration.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table): void {
            $table->id();
            $table->string('order_number', 24)->unique();

            $table->foreignId('customer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('seller_id')->constrained()->restrictOnDelete();

            $table->string('status', 16)->default('pending_payment');

            // The order's own copy: a store switching to pickup later must not
            // change how an order already in flight is fulfilled.
            $table->string('delivery_type', 10);

            $table->unsignedInteger('items_total_paise');
            $table->unsignedInteger('delivery_fee_paise')->default(0);
            $table->unsignedInteger('grand_total_paise');

            // Sum of the line snapshots. Stored so a payout run needs no recompute.
            $table->unsignedInteger('commission_total_paise')->default(0);
            $table->unsignedInteger('seller_payout_paise')->default(0);

            $table->string('delivery_name', 120)->nullable();
            $table->string('delivery_phone', 15)->nullable();
            $table->string('delivery_address_line', 255)->nullable();
            $table->string('delivery_city', 80)->nullable();
            $table->string('delivery_pincode', 6)->nullable();
            $table->decimal('delivery_lat', 10, 7)->nullable();
            $table->decimal('delivery_lng', 10, 7)->nullable();

            // Set once, by the move that earns it. placed_at is when the
            // commission snapshot became final; delivered_at opens payout.
            $table->timestamp('placed_at')->nullable();
            $table->timestamp('delivered_at')->nullable();

            $table->text('status_reason')->nullable();
            $table->timestamp('status_changed_at')->nullable();
            $table->foreignId('status_changed_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();

            // Named explicitly: the generated names exceed MySQL's 64-char limit.
            $table->index(['seller_id', 'status', 'placed_at'], 'orders_seller_queue_index');
            $table->index(['customer_id', 'status'], 'orders_customer_history_index');
            $table->index(['status', 'placed_at'], 'orders_admin_list_index');
            $table->index(['seller_id', 'delivered_at'], 'orders_payout_window_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
