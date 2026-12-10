<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Calendar dates (IST) on which a store is shut all day, whatever its weekly hours say. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seller_holidays', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->date('closed_on');
            $table->string('note', 100)->nullable();
            $table->timestamps();

            $table->unique(['seller_id', 'closed_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seller_holidays');
    }
};
