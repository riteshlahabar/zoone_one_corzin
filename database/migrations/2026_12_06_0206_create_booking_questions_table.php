<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The dropdowns on the booking form ("Home size", "Cleaning type"), defined
 * by admin per service category so the same question means the same thing
 * for every provider in it. The answers are snapshotted onto bookings.answers
 * as label/answer pairs, so renaming a question never rewrites a booking.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_questions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->string('label', 80);
            $table->json('options');
            $table->boolean('is_required')->default(true);
            $table->unsignedTinyInteger('position')->default(0);
            $table->timestamps();

            $table->index(['category_id', 'position'], 'booking_questions_order_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_questions');
    }
};
