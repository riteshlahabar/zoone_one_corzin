<?php

declare(strict_types=1);

use App\Enums\SellerStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Aadhaar and PAN back sides became required on 11-12-2026. Stores already
 * approved before that keep trading on their old one-file papers: they are
 * marked here, once, and KycRequirement skips the back sides for them.
 * Every store approved later (and every pending or new one) needs all five.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sellers', function (Blueprint $table): void {
            $table->boolean('kyc_back_sides_waived')->default(false);
        });

        DB::table('sellers')
            ->where('status', SellerStatus::Approved->value)
            ->update(['kyc_back_sides_waived' => true]);
    }

    public function down(): void
    {
        Schema::table('sellers', function (Blueprint $table): void {
            $table->dropColumn('kyc_back_sides_waived');
        });
    }
};
