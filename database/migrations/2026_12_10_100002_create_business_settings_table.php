<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row: the marketplace's public identity (name, logo, contact, social
 * links) and two switches — seller self-signup and the storefront
 * maintenance page. Read through BusinessSettingRepository, which caches it.
 * No row means the defaults in App\Models\BusinessSetting::DEFAULTS.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('business_name', 80);
            $table->string('logo_path')->nullable();
            $table->string('support_email', 150)->nullable();
            $table->string('support_phone', 20)->nullable();
            $table->string('address', 500)->nullable();
            $table->string('facebook_url', 255)->nullable();
            $table->string('instagram_url', 255)->nullable();
            $table->string('x_url', 255)->nullable();
            $table->string('youtube_url', 255)->nullable();
            $table->string('whatsapp_number', 15)->nullable();
            $table->boolean('seller_signup_enabled')->default(true);
            $table->boolean('maintenance_enabled')->default(false);
            $table->string('maintenance_message', 500)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_settings');
    }
};
