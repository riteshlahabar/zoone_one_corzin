<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The services of a booking that has several: one snapshot row each, in the
 * order they are done. A booking with a single service has no rows here; its
 * own columns say everything, as they do for every booking made before this.
 *
 * `bookings` keeps the totals and the joined names, so dropping this table
 * leaves every booking readable.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_services', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('position');
            $table->foreignId('service_item_id')->constrained('items')->restrictOnDelete();
            $table->foreignId('package_item_id')->constrained('items')->restrictOnDelete();

            $table->string('service_name', 150);
            $table->string('package_name', 150);
            $table->unsignedSmallInteger('duration_min_minutes')->nullable();
            $table->unsignedSmallInteger('duration_max_minutes');

            // Rupees, as on `bookings`. The discount is this service's share of the coupon.
            $table->decimal('price', 12, 2);
            $table->decimal('discount', 12, 2)->default(0);
            // The rate can differ per service: it follows the service's marketplace category.
            $table->unsignedInteger('commission_rate_bps')->default(0);
            $table->decimal('commission_flat_fee', 12, 2)->default(0);
            $table->decimal('commission', 12, 2)->default(0);
            $table->timestamps();

            $table->unique(['booking_id', 'service_item_id'], 'booking_services_once_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_services');
    }
};
