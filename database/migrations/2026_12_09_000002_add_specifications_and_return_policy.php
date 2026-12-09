<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What a seller writes for the product page's Specifications and
 * Delivery & Returns tabs (requested 09-12-2026).
 *
 * items.specifications — a list of {label, value} rows, shown under the
 *   automatic rows (unit, price, category, SKU).
 * items.return_policy  — this item's own returns line ("Not returnable —
 *   perishable"); when empty the store's policy is shown.
 * sellers.return_policy — the store's default returns and replacement policy.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('items', function (Blueprint $table): void {
            $table->json('specifications')->nullable()->after('description');
            $table->string('return_policy', 500)->nullable()->after('specifications');
        });

        Schema::table('sellers', function (Blueprint $table): void {
            $table->text('return_policy')->nullable()->after('delivery_fee_paise');
        });
    }

    public function down(): void
    {
        Schema::table('items', function (Blueprint $table): void {
            $table->dropColumn(['specifications', 'return_policy']);
        });

        Schema::table('sellers', function (Blueprint $table): void {
            $table->dropColumn('return_policy');
        });
    }
};
