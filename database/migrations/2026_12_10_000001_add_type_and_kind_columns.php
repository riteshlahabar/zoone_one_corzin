<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Super-categories become three fixed rows keyed by type; items record
 * whether they are a product or a service. Behaviour columns get defaults so
 * the admin form no longer has to send them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('super_categories', function (Blueprint $table): void {
            $table->string('type', 10)->nullable()->unique()->after('id');
            $table->string('display_mode', 20)->default('item-first')->change();
            $table->string('delivery_type', 10)->default('both')->change();
        });

        Schema::table('items', function (Blueprint $table): void {
            $table->string('kind', 10)->default('product')->after('category_id');
            $table->index('kind');
        });
    }

    public function down(): void
    {
        Schema::table('items', function (Blueprint $table): void {
            $table->dropIndex(['kind']);
            $table->dropColumn('kind');
        });

        Schema::table('super_categories', function (Blueprint $table): void {
            $table->dropUnique(['type']);
            $table->dropColumn('type');
        });
    }
};
