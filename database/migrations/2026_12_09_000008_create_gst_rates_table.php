<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * GST, decided 09-12-2026: admin keeps the rate list, a seller picks one per
 * product (category default as fallback), prices are GST-inclusive, and each
 * order line keeps the rate and the GST in it. Rates are basis points
 * (1800 = 18%) so nothing is a float.
 *
 * The four slabs in force since 22-09-2025 are inserted; admin edits the list.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gst_rates', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 40)->unique();
            $table->unsignedSmallInteger('rate_bps');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $now = now();
        DB::table('gst_rates')->insert(array_map(fn (array $r): array => $r + ['is_active' => true, 'created_at' => $now, 'updated_at' => $now], [
            ['name' => 'GST 0% (exempt)', 'rate_bps' => 0],
            ['name' => 'GST 5%', 'rate_bps' => 500],
            ['name' => 'GST 18%', 'rate_bps' => 1800],
            ['name' => 'GST 40%', 'rate_bps' => 4000],
        ]));

        Schema::table('categories', function (Blueprint $table): void {
            $table->foreignId('default_gst_rate_id')->nullable()->constrained('gst_rates')->nullOnDelete();
        });

        Schema::table('items', function (Blueprint $table): void {
            $table->foreignId('gst_rate_id')->nullable()->constrained('gst_rates')->nullOnDelete();
        });

        Schema::table('order_lines', function (Blueprint $table): void {
            $table->unsignedSmallInteger('gst_rate_bps')->default(0);
            $table->unsignedInteger('taxable_paise')->default(0);
            $table->unsignedInteger('gst_paise')->default(0);
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->unsignedInteger('gst_total_paise')->default(0);
            // 'intra' = CGST + SGST, 'inter' = IGST. Null on orders before GST.
            $table->string('gst_supply', 5)->nullable();
            $table->string('seller_gstin', 15)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn(['gst_total_paise', 'gst_supply', 'seller_gstin']));
        Schema::table('order_lines', fn (Blueprint $t) => $t->dropColumn(['gst_rate_bps', 'taxable_paise', 'gst_paise']));
        Schema::table('items', fn (Blueprint $t) => $t->dropConstrainedForeignId('gst_rate_id'));
        Schema::table('categories', fn (Blueprint $t) => $t->dropConstrainedForeignId('default_gst_rate_id'));
        Schema::dropIfExists('gst_rates');
    }
};
