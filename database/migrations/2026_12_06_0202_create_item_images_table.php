<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The gallery on a service page: one main image and up to three thumbnails
 * (screen 2 ships the gallery in full). `items.image_path` stays the cover;
 * these rows are the extra shots, ordered by position.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('item_images', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->string('path', 255);
            $table->unsignedTinyInteger('position')->default(0);
            $table->timestamps();

            $table->index(['item_id', 'position'], 'item_images_order_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_images');
    }
};
