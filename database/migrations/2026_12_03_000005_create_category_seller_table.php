<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Which categories inside its vertical a seller actually stocks. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('category_seller', function (Blueprint $table): void {
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();

            $table->primary(['seller_id', 'category_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('category_seller');
    }
};
