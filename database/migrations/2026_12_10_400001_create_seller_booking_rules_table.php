<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A provider's cancel / reschedule rules. At most one row per store; a store
 * with no row uses App\Booking\BookingRules::defaults(). A cutoff of 0 means
 * "no cutoff". Hours are whole hours before the booking's starts_at.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seller_booking_rules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('cancel_cutoff_hours')->default(2);
            $table->unsignedTinyInteger('reschedule_cutoff_hours')->default(2);
            $table->unsignedTinyInteger('max_reschedules')->default(2);
            $table->boolean('provider_can_cancel')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seller_booking_rules');
    }
};
