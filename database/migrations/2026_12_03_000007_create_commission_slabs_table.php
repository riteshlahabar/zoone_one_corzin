<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Commission as basis points, never a float percentage. 1000 bps = 10.00%.
 * A row with seller_id set overrides the vertical default from effective_from
 * onward; a shared slab is never edited in place.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commission_slabs', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->foreignId('super_category_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('seller_id')->nullable()->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('rate_bps');
            $table->unsignedInteger('flat_fee_paise')->default(0);
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            // Named explicitly: the generated name exceeds MySQL's 64-char limit.
            $table->index(
                ['super_category_id', 'seller_id', 'effective_from'],
                'commission_slabs_lookup_index',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commission_slabs');
    }
};
