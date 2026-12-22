<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One table held for one party. Free of charge, so there is no money here;
 * the service `bookings` table needs a package, a price and a commission, and
 * is left alone.
 *
 * starts_at / ends_at are IST wall clock like every other time (StoredTime);
 * `dateTime`, never a bare `timestamp` (see create_bookings_table). table_name
 * keeps the history readable after a table is deleted. cancelled_by says which
 * side called it off, for the other one to read.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('table_bookings', function (Blueprint $table): void {
            $table->id();
            $table->string('reference', 20)->unique();
            $table->foreignId('customer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('seller_id')->constrained()->restrictOnDelete();
            $table->foreignId('dining_table_id')->nullable()->constrained()->nullOnDelete();
            $table->string('table_name', 40);
            $table->unsignedTinyInteger('guests');
            $table->string('status', 16)->default('requested');
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('contact_name', 80);
            $table->string('contact_phone', 15);
            $table->string('note', 300)->nullable();
            $table->string('status_reason', 500)->nullable();
            $table->string('cancelled_by', 16)->nullable();
            $table->timestamps();

            $table->index(['seller_id', 'starts_at', 'ends_at'], 'table_bookings_hold_index');
            $table->index(['seller_id', 'status', 'starts_at'], 'table_bookings_queue_index');
            $table->index(['customer_id', 'starts_at'], 'table_bookings_customer_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('table_bookings');
    }
};
