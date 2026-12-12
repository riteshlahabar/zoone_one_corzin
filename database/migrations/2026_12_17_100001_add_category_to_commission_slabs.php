<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Points 76–77 and decision #61: a commission for one marketplace category
 * (e.g. Electronics 5 %), between a store's own override and the business-type
 * and platform defaults. One nullable column on the existing slab table; no
 * new table and no second commission module.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('commission_slabs', function (Blueprint $table): void {
            $table->foreignId('category_id')->nullable()->after('business_type')->constrained();
        });
    }

    public function down(): void
    {
        Schema::table('commission_slabs', function (Blueprint $table): void {
            $table->dropForeign(['category_id']);
            $table->dropColumn('category_id');
        });
    }
};
