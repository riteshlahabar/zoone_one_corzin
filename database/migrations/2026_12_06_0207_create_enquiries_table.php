<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "Send an Enquiry" on a service page (screen 2 reversal: the flow ships).
 * A customer asks one provider about one service; the provider answers once
 * from the seller panel. Between the two of them — no admin step.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('enquiries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->text('message');
            $table->text('reply')->nullable();
            $table->timestamp('replied_at')->nullable();
            $table->timestamps();

            $table->index(['seller_id', 'replied_at'], 'enquiries_inbox_index');
            $table->index(['customer_id', 'created_at'], 'enquiries_customer_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('enquiries');
    }
};
