<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per action taken on a seller's account, written by
 * RecordSellerEventAction in the same transaction as the change.
 * Append-only: no updated_at, and no code path edits or deletes a row.
 *
 *   event          SellerEvent value
 *   actor_type     SellerEventActor value: admin, system, seller
 *   actor_user_id  the admin or seller user; null for system
 *   meta           old → new values and other context
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seller_account_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->string('event', 40);
            $table->string('actor_type', 10);
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('reason')->nullable();
            $table->json('meta')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['seller_id', 'created_at']);
            $table->index(['seller_id', 'event']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seller_account_events');
    }
};
