<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A favourite may also be a petrol pump or trader the admin added as a nearby
 * place. A row names a store or a place, never both.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('favourite_stores', function (Blueprint $table): void {
            $table->unsignedBigInteger('seller_id')->nullable()->change();
            $table->foreignId('place_id')->nullable()->after('seller_id')->constrained()->cascadeOnDelete();
            $table->unique(['customer_id', 'place_id'], 'favourite_stores_customer_place_unique');
        });
    }

    public function down(): void
    {
        DB::table('favourite_stores')->whereNull('seller_id')->delete();

        Schema::table('favourite_stores', function (Blueprint $table): void {
            // The customer's own foreign key keeps the store unique index.
            $table->dropForeign(['place_id']);
            $table->dropUnique('favourite_stores_customer_place_unique');
            $table->dropColumn('place_id');
            $table->unsignedBigInteger('seller_id')->nullable(false)->change();
        });
    }
};
