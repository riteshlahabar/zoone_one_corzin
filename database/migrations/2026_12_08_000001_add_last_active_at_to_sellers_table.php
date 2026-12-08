<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * When the owner last used the seller panel. The inactivity sweep reads this
 * column and nothing else, so "no activity for a month" has one definition.
 *
 * Approval starts the clock, which is why existing approved stores are
 * backfilled from approved_at: without it every store already in the table
 * would look idle since the beginning of time and be deactivated on the
 * sweep's first run.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sellers', function (Blueprint $table): void {
            $table->timestamp('last_active_at')->nullable()->after('approved_at');

            $table->index(['status', 'last_active_at']);
        });

        $this->backfillFromApproval();
    }

    public function down(): void
    {
        Schema::table('sellers', function (Blueprint $table): void {
            $table->dropIndex(['status', 'last_active_at']);
            $table->dropColumn('last_active_at');
        });
    }

    /**
     * Row by row rather than one column-to-column UPDATE: copying a column in
     * SQL needs DB::raw(), and this project does not write raw SQL. It runs
     * once, over the stores that exist today.
     */
    private function backfillFromApproval(): void
    {
        DB::table('sellers')
            ->select('id', 'approved_at')
            ->whereNull('last_active_at')
            ->whereNotNull('approved_at')
            ->orderBy('id')
            ->lazyById()
            ->each(fn (object $seller) => DB::table('sellers')
                ->where('id', $seller->id)
                ->update(['last_active_at' => $seller->approved_at]));
    }
};
