<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Mail\MailManager;
use Illuminate\Support\ServiceProvider;

/**
 * Hangs the SMTP row off the mail manager's construction.
 *
 * **Why `resolving()` and not `boot()`.** Configuring mail in `boot()` would
 * query `mail_settings` on every request, including the thousands that send
 * nothing — and on shared hosting with the database cache driver that is a
 * real query, not a free one. The mail manager is resolved lazily, only when
 * something actually sends, and it reads `config('mail.*')` inside
 * `mailer()`. Rewriting the config as the manager is constructed is therefore
 * both late enough to be free and early enough to be read.
 *
 * `resolving(MailManager::class)` fires even though the facade asks the
 * container for `'mail.manager'`: the container matches resolving callbacks by
 * `instanceof` as well as by abstract name.
 */
final class MailServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->resolving(
            MailManager::class,
            function (): void {
                $this->app->make(MailConfigurator::class)->apply();
            },
        );
    }
}
