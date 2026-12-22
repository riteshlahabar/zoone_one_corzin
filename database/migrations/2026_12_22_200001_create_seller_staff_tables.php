<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Staff users of a seller account (owner, 21/12/2026). The login itself is a
 * `users` row with the role seller_staff and its own Active switch; this row
 * says whose staff it is and what it may do, and the second table which of the
 * account's shops it may open. No row, no access.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seller_staff', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_account_id')->constrained()->cascadeOnDelete();
            // One login is staff of one seller account only.
            $table->foreignId('user_id')->unique('seller_staff_user_uq')->constrained()->cascadeOnDelete();
            // App\Enums\StaffPermission values.
            $table->json('permissions');
            $table->timestamps();
        });

        Schema::create('seller_staff_stores', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_staff_id')->constrained('seller_staff')->cascadeOnDelete();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->unique(['seller_staff_id', 'seller_id'], 'staff_store_uq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seller_staff_stores');
        Schema::dropIfExists('seller_staff');
    }
};
