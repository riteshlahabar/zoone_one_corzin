<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Consolidated requirements 6.4–6.12 (approved changes 3 and 4, answers 4, 5, 9).
 *
 * - Plans run in months; existing day counts convert at 30 days = 1 month
 *   (never below 1). duration_days stays so history stays readable.
 * - One plan may be linked to several marketplace categories (pivot). A plan
 *   with no linked category is offered to every category, so the plans that
 *   exist today keep working.
 * - gateway_plan_id holds the Razorpay plan made for it, so none is made twice.
 * - Subscriptions: months snapshot, automatic renewal with consent, the
 *   Razorpay subscription id, and when the 7-day reminder went out.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscription_plans', function (Blueprint $table): void {
            $table->unsignedSmallInteger('duration_months')->default(1)->after('duration_days');
            $table->string('gateway_plan_id', 64)->nullable()->after('is_active');
        });

        DB::table('subscription_plans')->update([
            'duration_months' => DB::raw('GREATEST(1, ROUND(duration_days / 30))'),
        ]);

        Schema::create('subscription_plan_categories', function (Blueprint $table): void {
            $table->foreignId('subscription_plan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->primary(['subscription_plan_id', 'category_id']);
        });

        Schema::table('seller_subscriptions', function (Blueprint $table): void {
            $table->unsignedSmallInteger('duration_months')->nullable()->after('duration_days');
            $table->boolean('auto_renew')->default(false)->after('status');
            $table->timestamp('auto_renew_consented_at')->nullable()->after('auto_renew');
            $table->string('gateway_subscription_id', 64)->nullable()->after('gateway_payment_id');
            $table->timestamp('reminder_sent_at')->nullable()->after('ends_at');
        });

        DB::table('seller_subscriptions')->update([
            'duration_months' => DB::raw('GREATEST(1, ROUND(duration_days / 30))'),
        ]);
    }

    public function down(): void
    {
        Schema::table('seller_subscriptions', function (Blueprint $table): void {
            $table->dropColumn(['duration_months', 'auto_renew', 'auto_renew_consented_at', 'gateway_subscription_id', 'reminder_sent_at']);
        });

        Schema::dropIfExists('subscription_plan_categories');

        Schema::table('subscription_plans', function (Blueprint $table): void {
            $table->dropColumn(['duration_months', 'gateway_plan_id']);
        });
    }
};
