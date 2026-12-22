<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Only what the admin changed about a message: switched off, or new text.
 * The list of messages and their default texts live in
 * App\WhatsApp\Messages\MessageType, so a missing row means "on, default".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_message_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('message_type', 60)->unique();
            $table->boolean('is_enabled')->default(true);
            // Null means the default text.
            $table->text('body')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_message_settings');
    }
};
