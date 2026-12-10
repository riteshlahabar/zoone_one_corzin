<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A store's trading window per weekday (ISO 1 = Monday … 7 = Sunday), IST
 * wall clock. One row per day, always seven: a closed day keeps its times so
 * re-opening it restores them. opens_at > closes_at is an overnight window.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seller_weekly_hours', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('weekday');
            $table->time('opens_at')->default('09:00:00');
            $table->time('closes_at')->default('21:00:00');
            $table->boolean('is_closed')->default(false);
            $table->timestamps();

            $table->unique(['seller_id', 'weekday']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seller_weekly_hours');
    }
};
