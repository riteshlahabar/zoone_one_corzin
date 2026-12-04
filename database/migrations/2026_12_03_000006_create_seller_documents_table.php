<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** KYC uploads shown in the admin KYC viewer. Mime and size recorded at upload. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seller_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->string('type', 30);
            $table->string('original_name', 255);
            $table->string('path', 255);
            $table->string('mime', 100);
            $table->unsignedInteger('size_bytes');
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index(['seller_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seller_documents');
    }
};
