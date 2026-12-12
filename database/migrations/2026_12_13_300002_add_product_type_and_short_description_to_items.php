<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Simple or Variable product (points 15, 17, 19) and an optional short
 * description (point 15). Every existing row stays Simple; its older size or
 * pack variants keep working until the seller changes them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('items', function (Blueprint $table): void {
            $table->string('product_type', 10)->default('simple')->after('kind');
            $table->string('short_description', 255)->nullable()->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('items', function (Blueprint $table): void {
            $table->dropColumn(['product_type', 'short_description']);
        });
    }
};
