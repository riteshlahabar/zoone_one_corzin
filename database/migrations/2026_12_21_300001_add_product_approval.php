<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Admin approval of seller products (21-12-2026).
 *
 * items.approval_requested_at: when the product, or a change to it, was sent
 * to ZooneOne; null when nothing waits. The approvals list is read oldest
 * first by it. item_change_requests: the change to an approved product that
 * is not live yet, at most one per product. It is deleted once approved or
 * withdrawn; the store's history keeps the decision.
 *
 * No product changes status here: what is published today stays published and
 * counts as approved.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('items', function (Blueprint $table): void {
            $table->timestamp('approval_requested_at')->nullable()->after('status_changed_by');
        });

        DB::table('items')->where('status', 'pending_review')->where('kind', 'product')->whereNull('parent_item_id')
            ->update(['approval_requested_at' => DB::raw('COALESCE(status_changed_at, created_at)')]);

        Schema::create('item_change_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('item_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->string('status', 16)->default('pending');
            $table->json('proposed');
            $table->string('reason', 500)->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index('status');
        });
    }

    public function down(): void
    {
        // The live products were never touched by a waiting change, so
        // dropping the table loses only the proposals.
        Schema::dropIfExists('item_change_requests');

        Schema::table('items', function (Blueprint $table): void {
            $table->dropColumn('approval_requested_at');
        });
    }
};
