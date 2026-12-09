<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One store's request for, or period on, a plan.
 *
 * Name, price and length are snapshotted from the plan, so an admin editing a
 * plan never rewrites what a store already paid for. The window is set on
 * activation, not on request: a paid plan is confirmed by an admin once the
 * money has arrived, because the offline gateway has no callback to trust.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seller_subscriptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subscription_plan_id')->constrained()->restrictOnDelete();
            $table->string('plan_name', 120);
            $table->unsignedBigInteger('price_paise');
            $table->unsignedSmallInteger('duration_days');
            $table->string('status', 20)->default('pending');
            $table->string('payment_reference', 100)->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('decision_note', 1000)->nullable();
            $table->timestamps();

            $table->index(['seller_id', 'status', 'ends_at']);
            $table->index(['status', 'decided_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seller_subscriptions');
    }
};
