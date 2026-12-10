<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Optional offer image on a seller coupon (12-12-2026). A path on the
 * public disk under `offers/{seller_id}/`, written only by
 * SaveCouponImageAction; null means the storefront falls back to the
 * store's cover, then the placeholder.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('coupons', function (Blueprint $table): void {
            $table->string('image_path', 191)->nullable()->after('title');
        });
    }

    public function down(): void
    {
        Schema::table('coupons', function (Blueprint $table): void {
            $table->dropColumn('image_path');
        });
    }
};
