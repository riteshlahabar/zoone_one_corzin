<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A customer's delivery address book.
 *
 * The columns are deliberately the same set the orders table snapshots
 * (delivery_name … delivery_lng) and no wider: an order copies this row at
 * placement, so a field no order can carry would be a field nothing reads.
 *
 * lat/lng are nullable because a typed address has none until the customer
 * drops a pin. ServiceabilityChecker falls back to the pincode when they are
 * missing, so an address without coordinates is still usable.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('addresses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();

            $table->string('label', 40);
            $table->string('contact_name', 120);
            $table->string('contact_phone', 15);
            $table->string('address_line', 255);
            $table->string('city', 80);
            $table->string('pincode', 6);
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();

            $table->boolean('is_default')->default(false);

            $table->timestamps();

            // The address book screen lists one customer's rows, default first.
            $table->index(['customer_id', 'is_default'], 'addresses_customer_default_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('addresses');
    }
};
