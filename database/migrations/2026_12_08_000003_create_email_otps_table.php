<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One login code that was mailed to one address.
 *
 * **`code_hash`, never the code.** A six-digit secret in a readable column is
 * a readable password: anyone with a database dump, a replica or a backup file
 * could sign in as any customer without ever touching their inbox. The code
 * exists in plaintext only inside the request that generated it, long enough
 * to be mailed, and is compared with `Hash::check` afterwards.
 *
 * **`email`, not `user_id`.** The row is written before anything is proven
 * about who asked, and the lookup at verification is by the address that was
 * typed. A foreign key would also leak which addresses have accounts: a
 * request for an unknown address must be indistinguishable from a request for
 * a real one, and RequestEmailOtpAction keeps it that way by writing no row at
 * all — a nullable FK would invite a later "insert anyway" that reopens the
 * enumeration hole.
 *
 * **`attempts` is a column, not a cache counter.** Six digits is a million
 * guesses, which is nothing to a script; the counter has to survive the cache
 * being flushed, so it lives beside the code it protects. VerifyEmailOtpAction
 * is the only writer.
 *
 * No `role`. The storefront is the only surface with code login — the two
 * panels keep passwords — so a column distinguishing surfaces would have one
 * value. See docs/map/email-otp-login.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_otps', function (Blueprint $table): void {
            $table->id();

            $table->string('email', 150);
            $table->string('code_hash');

            // dateTime, not timestamp: a bare non-nullable timestamp() lets
            // MySQL invent its own default, which MigrationSchemaSmokeTest
            // rejects across the whole schema. Expiry is always written by
            // RequestEmailOtpAction, so it needs no default at all.
            $table->dateTime('expires_at');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('consumed_at')->nullable();

            // IPv6-sized. Kept for the abuse trail only — the throttle itself
            // is the rate limiter, not this column.
            $table->string('requested_ip', 45)->nullable();

            $table->timestamps();

            // The verification read: the newest live code for one address.
            $table->index(['email', 'consumed_at'], 'email_otps_email_consumed_index');

            // The sweep that drops expired rows, so the table does not grow
            // without bound on shared hosting.
            $table->index('expires_at', 'email_otps_expires_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_otps');
    }
};
