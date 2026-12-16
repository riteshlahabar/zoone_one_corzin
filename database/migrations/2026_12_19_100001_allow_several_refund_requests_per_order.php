<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Owner's decision (16-12-2026): after one product of an order is refunded,
 * another product of it may be asked for later. One open request at a time is
 * RequestRefundAction's rule, kept under a lock on the order row.
 *
 * - refund_requests.order_id: plain index instead of unique. Each request
 *   keeps its own gateway refund id and date.
 * - seller_ledger_entries.refund_request_id: one refund entry per request. An
 *   entry written for a request reaches its order through the request and
 *   leaves order_id empty, so unique(order_id, type) stays as it is and goes
 *   on stopping a second sale entry, on MySQL, MariaDB and SQLite alike.
 */
return new class extends Migration
{
    public function up(): void
    {
        // The new index comes first: MySQL needs one for the foreign key at all times.
        Schema::table('refund_requests', function (Blueprint $table): void {
            $table->index('order_id', 'refund_requests_order_id_index');
        });
        Schema::table('refund_requests', function (Blueprint $table): void {
            $table->dropUnique('refund_requests_order_id_unique');
        });
        Schema::table('refund_requests', function (Blueprint $table): void {
            $table->string('gateway_refund_id', 64)->nullable()->after('approved_amount');
            $table->timestamp('refunded_at')->nullable()->after('gateway_refund_id');
        });
        Schema::table('seller_ledger_entries', function (Blueprint $table): void {
            $table->foreignId('refund_request_id')->nullable()->after('order_id')
                ->constrained()->restrictOnDelete();
            $table->unique('refund_request_id', 'seller_ledger_refund_request_unique');
        });

        $this->carryOver();
    }

    public function down(): void
    {
        // Checked before anything is touched: this schema holds one request per order.
        $several = DB::table('refund_requests')->select('order_id')->groupBy('order_id')
            ->havingRaw('COUNT(*) > 1')->get()->count();

        if ($several > 0) {
            throw new RuntimeException("{$several} order(s) have more than one refund request. Rolling back would lose refund history, so nothing was changed.");
        }

        DB::table('seller_ledger_entries')->whereNotNull('refund_request_id')->whereNull('order_id')
            ->select(['id', 'refund_request_id'])->chunkById(500, function ($entries): void {
                foreach ($entries as $entry) {
                    DB::table('seller_ledger_entries')->where('id', $entry->id)->update([
                        'order_id' => DB::table('refund_requests')->where('id', $entry->refund_request_id)->value('order_id'),
                    ]);
                }
            });

        Schema::table('seller_ledger_entries', function (Blueprint $table): void {
            $table->dropForeign(['refund_request_id']);
        });
        Schema::table('seller_ledger_entries', function (Blueprint $table): void {
            $table->dropUnique('seller_ledger_refund_request_unique');
            $table->dropColumn('refund_request_id');
        });
        Schema::table('refund_requests', function (Blueprint $table): void {
            $table->dropColumn(['gateway_refund_id', 'refunded_at']);
            $table->unique('order_id', 'refund_requests_order_id_unique');
        });
        Schema::table('refund_requests', function (Blueprint $table): void {
            $table->dropIndex('refund_requests_order_id_index');
        });
    }

    /** Approved requests take their payment's refund id and date; their refund entry is linked to them. */
    private function carryOver(): void
    {
        DB::table('refund_requests')->where('status', 'approved')->select(['id', 'order_id'])
            ->chunkById(500, function ($requests): void {
                foreach ($requests as $request) {
                    $payment = DB::table('payments')->where('order_id', $request->order_id)
                        ->whereNotNull('refunded_at')->orderByDesc('id')->first(['gateway_refund_id', 'refunded_at']);

                    if ($payment !== null) {
                        DB::table('refund_requests')->where('id', $request->id)->update([
                            'gateway_refund_id' => $payment->gateway_refund_id,
                            'refunded_at' => $payment->refunded_at,
                        ]);
                    }

                    DB::table('seller_ledger_entries')->where('order_id', $request->order_id)->where('type', 'refund')
                        ->update(['refund_request_id' => $request->id]);
                }
            });
    }
};
