<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Admin uploads an image per super-category (12-12-2026), as categories
 * already could. Holds a public-disk path written by SaveCategoryImageAction.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('super_categories', function (Blueprint $table): void {
            $table->string('image_path', 255)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('super_categories', function (Blueprint $table): void {
            $table->dropColumn('image_path');
        });
    }
};
