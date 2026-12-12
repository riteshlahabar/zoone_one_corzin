<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Consolidated requirements 6.2–6.3 (approved change 2): each store has its
 * own revenue model. Existing stores keep today's behaviour (answer 2):
 * subscription + commission.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sellers', function (Blueprint $table): void {
            $table->string('revenue_model', 30)->default('subscription_commission')->after('is_published');
        });
    }

    public function down(): void
    {
        Schema::table('sellers', function (Blueprint $table): void {
            $table->dropColumn('revenue_model');
        });
    }
};
