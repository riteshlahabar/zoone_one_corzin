<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** An admin may reject one KYC paper with a reason the seller is shown. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('seller_documents', function (Blueprint $table): void {
            $table->timestamp('rejected_at')->nullable()->after('verified_at');
            $table->string('rejection_reason', 255)->nullable()->after('rejected_at');
        });
    }

    public function down(): void
    {
        Schema::table('seller_documents', function (Blueprint $table): void {
            $table->dropColumn(['rejected_at', 'rejection_reason']);
        });
    }
};
