<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Account history for multiple stores: KYC and approval events belong to the
 * seller account, which may have no store yet, so an event names its account
 * always and its store only when it is about one store.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('seller_account_events', function (Blueprint $table): void {
            $table->foreignId('seller_account_id')->nullable()->after('id')->constrained();
        });

        DB::statement('UPDATE seller_account_events SET seller_account_id = (SELECT seller_account_id FROM sellers WHERE sellers.id = seller_account_events.seller_id)');

        Schema::table('seller_account_events', function (Blueprint $table): void {
            $table->unsignedBigInteger('seller_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Account-only events have no store to go back to; they are kept against the account's oldest store.
        DB::statement('UPDATE seller_account_events SET seller_id = (SELECT MIN(id) FROM sellers WHERE sellers.seller_account_id = seller_account_events.seller_account_id) WHERE seller_id IS NULL');

        Schema::table('seller_account_events', function (Blueprint $table): void {
            $table->unsignedBigInteger('seller_id')->nullable(false)->change();
            $table->dropForeign(['seller_account_id']);
            $table->dropColumn('seller_account_id');
        });
    }
};
