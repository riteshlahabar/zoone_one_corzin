<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A mobile code now has a purpose: signing in, or creating an account
 * (owner, 22/12/2026). A sign-up code has no account yet, so user_id may be
 * empty; the purpose keeps a sign-in code from opening a sign-up and back.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('phone_otps', function (Blueprint $table): void {
            $table->string('purpose', 20)->default('sign-in')->after('phone');
            $table->unsignedBigInteger('user_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('phone_otps')->whereNull('user_id')->delete();

        Schema::table('phone_otps', function (Blueprint $table): void {
            $table->unsignedBigInteger('user_id')->nullable(false)->change();
            $table->dropColumn('purpose');
        });
    }
};
