<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Consolidated requirements 6.14–6.15 and 11.4 (approved change 5). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('business_settings', function (Blueprint $table): void {
            $table->unsignedSmallInteger('subscription_grace_days')->default(3)->after('min_listings_to_publish');
            $table->string('favicon_path')->nullable()->after('logo_path');
        });
    }

    public function down(): void
    {
        Schema::table('business_settings', function (Blueprint $table): void {
            $table->dropColumn(['subscription_grace_days', 'favicon_path']);
        });
    }
};
