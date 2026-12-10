<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The Returns & Refunds page: what the customer wants (request_type) and which
 * order lines, in what quantity, the request covers.
 *
 * refund_request_lines.amount_paise is a snapshot taken when the request is
 * raised (paid for that quantity, after coupon; integer paise); the requested amount is their
 * sum. Requests raised before this page have no lines.
 *
 * The reason list now follows the design: the old "quality_issue" reads as
 * "not_as_described".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('refund_requests', function (Blueprint $table): void {
            $table->string('request_type', 20)->default('return_refund')->after('status');
        });

        Schema::create('refund_request_lines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('refund_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_line_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('qty');
            $table->unsignedBigInteger('amount_paise');
            $table->timestamps();

            $table->unique(['refund_request_id', 'order_line_id'], 'refund_request_lines_unique');
        });

        DB::table('refund_requests')->where('reason', 'quality_issue')->update(['reason' => 'not_as_described']);
    }

    public function down(): void
    {
        DB::table('refund_requests')->where('reason', 'not_as_described')->update(['reason' => 'quality_issue']);
        DB::table('refund_requests')->whereIn('reason', ['size_fit', 'changed_mind'])->update(['reason' => 'other']);

        Schema::dropIfExists('refund_request_lines');

        Schema::table('refund_requests', function (Blueprint $table): void {
            $table->dropColumn('request_type');
        });
    }
};
