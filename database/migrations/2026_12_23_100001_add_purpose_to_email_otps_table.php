<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A mailed code now has a purpose: the customer sign-in or the seller one
 * (owner, 23/12/2026). Codes already there are customers', so they take the
 * default.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('email_otps', function (Blueprint $table): void {
            $table->string('purpose', 20)->default('sign-in')->after('email');
        });
    }

    public function down(): void
    {
        Schema::table('email_otps', function (Blueprint $table): void {
            $table->dropColumn('purpose');
        });
    }
};
