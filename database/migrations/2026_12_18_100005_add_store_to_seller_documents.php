<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Consolidated requirements 5.6–5.8 (approved change 6): a food store's FSSAI
 * document belongs to that store; KYC documents keep seller_id empty.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('seller_documents', function (Blueprint $table): void {
            $table->foreignId('seller_id')->nullable()->after('seller_account_id')->constrained()->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('seller_documents', function (Blueprint $table): void {
            $table->dropForeign(['seller_id']);
            $table->dropColumn('seller_id');
        });
    }
};
