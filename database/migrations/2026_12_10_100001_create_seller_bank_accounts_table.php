<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Where a store's withdrawals are sent. One row per store.
 *
 * account_number is `text` because the model casts it `encrypted`: the
 * ciphertext is far longer than the 9-18 digits it holds, and an account
 * number at rest in plain text is a leak waiting for a database dump.
 *
 * verified_at / verified_by are cleared by SaveBankAccountAction whenever a
 * verified row is edited, so a changed account is never paid unchecked.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seller_bank_accounts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('account_holder', 120);
            $table->text('account_number');
            $table->string('ifsc', 11);
            $table->string('bank_name', 120);
            $table->string('upi_id', 80)->nullable();
            $table->dateTime('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seller_bank_accounts');
    }
};
