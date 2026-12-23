<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * ZooneOne approves a store before it is published the first time (23-12-2026).
 *
 * publish_requested_at: when the seller's request was sent; null when none
 * waits. publish_approved_at: when the store was approved, once and for good.
 * publish_reject_reason: why the last request was refused, until a new one is
 * sent.
 *
 * Every store that is published today, or was published before, counts as
 * approved. "Before" is read from its history: a store can only have been
 * published, or unpublished, if it was once live. is_published is not touched,
 * so no store changes for customers.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sellers', function (Blueprint $table): void {
            $table->timestamp('publish_requested_at')->nullable()->after('is_published');
            $table->timestamp('publish_approved_at')->nullable()->after('publish_requested_at');
            $table->string('publish_reject_reason', 500)->nullable()->after('publish_approved_at');
        });

        DB::table('sellers')
            ->where(fn (Builder $live) => $live
                ->where('is_published', true)
                ->orWhereExists(fn (Builder $event) => $event->select('seller_account_events.id')->from('seller_account_events')
                    ->whereColumn('seller_account_events.seller_id', 'sellers.id')
                    ->whereIn('seller_account_events.event', ['store_published', 'store_unpublished'])))
            ->update(['publish_approved_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('sellers', function (Blueprint $table): void {
            $table->dropColumn(['publish_requested_at', 'publish_approved_at', 'publish_reject_reason']);
        });
    }
};
