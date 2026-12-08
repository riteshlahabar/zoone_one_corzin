<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The one SMTP account the whole marketplace sends from. One row, ever.
 *
 * **Why this is a table and the gateway keys are not.** `docs/security.md` and
 * the System settings screen both say payment keys stay in the environment,
 * because a gateway an operator could repoint from a browser is a way to
 * divert money. Mail is the other shape of the same question and gets the
 * other answer: the sending account is an operations detail that changes when
 * a plan or a provider changes, it carries no money, and asking the client to
 * SSH in to rotate an SMTP password is how a marketplace ends up never
 * rotating it. The residual risk is written down in
 * `docs/security-mail-settings.md` — it is real, not waved away.
 *
 * `password` is a text column, not a string: `encrypted` casts store the
 * ciphertext, which is far longer than the secret. It is never read back into
 * a form field — see MailSettingsForm.
 *
 * No `is_active` flag. A row either exists, and the app sends through it, or
 * it does not, and the app falls back to the environment. A row that existed
 * but was switched off would be a third state nothing needs.
 *
 * No `seller_id`. OTP and order mail authenticate a person to ZooneOne, not to
 * a store, and SPF/DKIM are tied to this platform's domain — mail sent as a
 * seller's own address would fail authentication at the recipient. A seller's
 * address is a reply-to, which is a column on `sellers` already.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mail_settings', function (Blueprint $table): void {
            $table->id();

            $table->string('mailer', 20)->default('smtp');
            $table->string('host', 150);
            $table->unsignedSmallInteger('port');

            // 'tls', 'ssl', or null for no encryption. Validated against that
            // list in the form; not an enum column, because a provider that
            // wants a fourth value should not need a migration.
            $table->string('encryption', 10)->nullable();

            $table->string('username', 150)->nullable();
            $table->text('password')->nullable();

            $table->string('from_address', 150);
            $table->string('from_name', 100);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mail_settings');
    }
};
