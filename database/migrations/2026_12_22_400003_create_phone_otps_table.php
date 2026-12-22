<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sign-in codes sent to a customer's mobile number on WhatsApp (or to the
 * account's email when WhatsApp is down). Same rules as email_otps: only the
 * hash is stored, five guesses per code, one use.
 *
 * user_id ties the code to the one account it was issued for, so a number
 * that later moves to another account opens nothing.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('phone_otps', function (Blueprint $table): void {
            $table->id();
            $table->string('phone', 10);
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('code_hash');
            $table->dateTime('expires_at');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->dateTime('consumed_at')->nullable();
            $table->string('requested_ip', 45)->nullable();
            $table->timestamps();

            $table->index(['phone', 'consumed_at'], 'phone_otps_phone_consumed_index');
            $table->index('expires_at', 'phone_otps_expires_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('phone_otps');
    }
};
