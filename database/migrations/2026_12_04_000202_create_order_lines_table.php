<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A line is a snapshot, not a view of the catalog. Name, unit and price are
 * copied at placement, and the commission columns copy the slab that was live
 * on that day — editing a slab or repricing an item never rewrites history.
 *
 * commission_slab_id is kept for the audit trail only and goes null if the slab
 * row is ever deleted; the rate and fee that were actually charged stay here.
 *
 * item_id is restrictOnDelete: an item that has been ordered cannot be deleted,
 * which is what keeps a payout statement reconcilable.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_lines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained()->restrictOnDelete();

            $table->string('item_name', 150);
            $table->string('unit_label', 40);
            $table->string('sku', 60)->nullable();

            $table->unsignedInteger('unit_price_paise');
            $table->unsignedSmallInteger('quantity');
            $table->unsignedInteger('line_total_paise');

            $table->foreignId('commission_slab_id')->nullable()
                ->constrained('commission_slabs')->nullOnDelete();
            $table->unsignedSmallInteger('commission_rate_bps');
            $table->unsignedInteger('commission_flat_fee_paise')->default(0);
            $table->unsignedInteger('commission_paise');

            $table->timestamps();

            // One line per item per order. When ItemVariant ships, the key
            // extends to include the variant rather than being dropped.
            $table->unique(['order_id', 'item_id'], 'order_lines_item_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_lines');
    }
};
