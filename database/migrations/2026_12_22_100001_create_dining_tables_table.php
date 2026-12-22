<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The tables of a restaurant that customers may book. An inactive table takes
 * no new booking; one with upcoming bookings cannot be deleted
 * (DeleteDiningTableAction).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dining_tables', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->string('name', 40);
            $table->unsignedTinyInteger('seats');
            $table->string('area', 16);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['seller_id', 'name'], 'dining_tables_name_unique');
            $table->index(['seller_id', 'is_active', 'seats'], 'dining_tables_fit_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dining_tables');
    }
};
