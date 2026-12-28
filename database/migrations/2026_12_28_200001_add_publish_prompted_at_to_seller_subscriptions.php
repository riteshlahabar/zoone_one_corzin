<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * When the "Now publish your store" popup was shown for this period; null
 * until then, so it opens by itself once, on whichever device comes first.
 *
 * Periods active before the popup existed count as shown. A request still
 * waiting stays null: its popup opens once ZooneOne confirms the payment.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('seller_subscriptions', function (Blueprint $table): void {
            $table->timestamp('publish_prompted_at')->nullable()->after('reminder_sent_at');
        });

        DB::table('seller_subscriptions')->where('status', 'active')->update(['publish_prompted_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('seller_subscriptions', function (Blueprint $table): void {
            $table->dropColumn('publish_prompted_at');
        });
    }
};
