<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A review of a petrol pump or a market yard trader needs no order or booking.
 * One the admin added has no store, so the review points at the place instead.
 * One per customer for each is held by the unique store_review_key.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reviews', function (Blueprint $table): void {
            $table->unsignedBigInteger('seller_id')->nullable()->change();
            $table->foreignId('place_id')->nullable()->after('seller_id')->constrained()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        DB::table('reviews')->whereNull('seller_id')->delete();

        Schema::table('reviews', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('place_id');
            $table->unsignedBigInteger('seller_id')->nullable(false)->change();
        });
    }
};
