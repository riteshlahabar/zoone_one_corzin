<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The WhatsApp outbox, which is also the admin's log.
 *
 * A row is written in the same transaction as the order or booking change it
 * announces, so a rolled-back change leaves no message. The scheduler sends
 * due rows each minute; a row is claimed (status 'sending' + claim_token)
 * before it is sent, so two runs at once never send it twice.
 *
 * Login codes are never written here: they are sent at once and kept only
 * as a hash in phone_otps.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_messages', function (Blueprint $table): void {
            $table->id();
            $table->string('message_type', 60);
            $table->string('audience', 10);
            // Order number or booking reference, for the log only.
            $table->string('reference', 40)->nullable();
            // 91 + 10 digits; null when the person has no mobile number.
            $table->string('phone', 15)->nullable();
            $table->text('body');
            // One row per event and recipient, whatever happens.
            $table->string('dedupe_key', 120)->unique();
            // pending, sending, sent, failed, unknown, stale, skipped
            $table->string('status', 12)->default('pending');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->dateTime('queued_at');
            $table->dateTime('available_at');
            $table->string('claim_token', 36)->nullable();
            $table->dateTime('claimed_at')->nullable();
            $table->dateTime('sent_at')->nullable();
            $table->string('error', 120)->nullable();
            $table->timestamps();

            $table->index(['status', 'available_at'], 'whatsapp_messages_due_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_messages');
    }
};
