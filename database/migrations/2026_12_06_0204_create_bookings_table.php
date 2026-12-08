<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A service booking: between one customer and one provider, with no admin step.
 *
 * Names, prices, durations and the address are SNAPSHOTS taken at placement,
 * as order_lines does, so a later edit to the package or the address book
 * never rewrites a booking the customer already agreed to.
 *
 * starts_at / ends_at are UTC. ends_at = starts_at + the package's MAX
 * duration, which is what the slot calendar counts against capacity.
 *
 * Money is integer paise. payment_method is `pay_after_service` until a
 * gateway is connected; no money moves at placement or on a cancel.
 *
 * The reschedule_* trio is one pending request at a time. The provider
 * approves it (the times move) or declines it (the trio is cleared).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table): void {
            $table->id();
            $table->string('reference', 20)->unique();
            $table->foreignId('customer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('seller_id')->constrained()->restrictOnDelete();
            $table->foreignId('service_item_id')->constrained('items')->restrictOnDelete();
            $table->foreignId('package_item_id')->constrained('items')->restrictOnDelete();

            $table->string('status', 20)->default('awaiting_provider');
            $table->string('location', 16);
            $table->foreignId('address_id')->nullable()->constrained()->nullOnDelete();
            $table->string('contact_phone', 15)->nullable();
            $table->string('address_text', 500)->nullable();
            $table->char('service_pincode', 6)->nullable();

            // `dateTime`, not `timestamp`. MySQL gives a bare `TIMESTAMP NOT
            // NULL` an implicit default: the first such column in a table
            // silently becomes `DEFAULT CURRENT_TIMESTAMP ON UPDATE
            // CURRENT_TIMESTAMP` — which would rewrite starts_at on every
            // save — and the second fails outright with error 1067. `DATETIME`
            // takes no implicit default, and it stores the UTC instant
            // `StoredTime` hands it without the session-timezone conversion
            // `TIMESTAMP` applies on the way in and out.
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');

            $table->string('service_name', 150);
            $table->string('package_name', 150);
            $table->unsignedSmallInteger('duration_min_minutes')->nullable();
            $table->unsignedSmallInteger('duration_max_minutes');

            $table->unsignedInteger('price_paise');
            $table->unsignedInteger('visit_fee_paise')->default(0);
            $table->unsignedInteger('total_paise');
            $table->string('payment_method', 24)->default('pay_after_service');

            $table->json('answers')->nullable();
            $table->text('notes')->nullable();
            $table->text('status_reason')->nullable();

            $table->timestamp('reschedule_starts_at')->nullable();
            $table->string('reschedule_reason', 80)->nullable();
            $table->text('reschedule_note')->nullable();

            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->index(['customer_id', 'starts_at'], 'bookings_customer_index');
            $table->index(['seller_id', 'status', 'starts_at'], 'bookings_provider_queue_index');
            $table->index(['seller_id', 'starts_at', 'ends_at'], 'bookings_slot_load_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
