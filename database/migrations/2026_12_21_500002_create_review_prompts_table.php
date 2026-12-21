<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The "How was your order?" popup still owed for one finished order or booking
 * (owner, 21-12-2026). One of order_id / booking_id is set.
 *
 * The row is written when the order is delivered or the booking completed, so
 * everything finished before this table existed has none and is never prompted.
 * last_prompted_on is an IST calendar day: it keeps the popup to once a day on
 * every device. closed_at ends it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('review_prompts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('booking_id')->nullable()->unique()->constrained()->cascadeOnDelete();
            $table->date('last_prompted_on')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            // The one query an ordinary page asks for a signed-in customer.
            $table->index(['customer_id', 'closed_at'], 'review_prompts_due_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('review_prompts');
    }
};
