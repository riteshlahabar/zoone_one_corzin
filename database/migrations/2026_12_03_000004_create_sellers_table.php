<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A store awaiting or holding approval. status_reason / status_changed_by cover
 * all three admin decisions (approve, reject, suspend) without a column each.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sellers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('super_category_id')->constrained()->restrictOnDelete();

            $table->string('store_name', 150);
            $table->string('slug', 160)->unique();
            $table->string('status', 12)->default('pending');

            $table->string('phone', 15);
            $table->string('email', 150)->nullable();
            $table->string('gstin', 15)->nullable();
            $table->string('fssai', 14)->nullable();

            $table->string('address_line', 255);
            $table->string('city', 80);
            $table->string('state', 80);
            $table->string('pincode', 6);
            $table->decimal('lat', 10, 7);
            $table->decimal('lng', 10, 7);
            $table->decimal('zone_radius_km', 5, 2)->default(5);

            $table->string('delivery_type', 10)->default('seller');
            $table->time('opens_at')->default('09:00:00');
            $table->time('closes_at')->default('21:00:00');
            $table->boolean('is_open')->default(true);
            $table->unsignedInteger('min_order_paise')->nullable();

            $table->timestamp('approved_at')->nullable();
            $table->text('status_reason')->nullable();
            $table->timestamp('status_changed_at')->nullable();
            $table->foreignId('status_changed_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['super_category_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sellers');
    }
};
