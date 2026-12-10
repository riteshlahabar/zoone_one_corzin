<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A customer's refund / return request on a delivered order, and the admin's
 * decision on it. One request per order, ever: order_id is unique.
 *
 * seller_id is copied from the order so the seller's list scopes on an
 * indexed column of its own. approved_paise is integer paise, never a float.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('refund_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20)->default('pending');
            $table->string('reason', 30);
            $table->text('note')->nullable();
            $table->string('photo_path')->nullable();
            $table->unsignedBigInteger('approved_paise')->nullable();
            $table->text('decision_note')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            $table->index(['seller_id', 'status'], 'refund_requests_seller_status');
            $table->index(['status', 'created_at'], 'refund_requests_admin_queue');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('refund_requests');
    }
};
