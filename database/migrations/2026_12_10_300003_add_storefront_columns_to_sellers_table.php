<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What a customer sees of a store beyond its record: logo and cover (paths on
 * the public disk), a short description, and the average preparation time.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sellers', function (Blueprint $table): void {
            $table->string('logo_path', 255)->nullable();
            $table->string('cover_path', 255)->nullable();
            $table->string('description', 1000)->nullable();
            $table->unsignedSmallInteger('prep_minutes')->default(30);
        });
    }

    public function down(): void
    {
        Schema::table('sellers', function (Blueprint $table): void {
            $table->dropColumn(['logo_path', 'cover_path', 'description', 'prep_minutes']);
        });
    }
};
