<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Closes the loop left open in 000002, now that commission_slabs exists. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('super_categories', function (Blueprint $table): void {
            $table->foreign('default_commission_slab_id')
                ->references('id')
                ->on('commission_slabs')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('super_categories', function (Blueprint $table): void {
            $table->dropForeign(['default_commission_slab_id']);
        });
    }
};
