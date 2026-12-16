<?php

declare(strict_types=1);

namespace App\Mail;

use App\Repositories\Contracts\MailSettingRepositoryContract;
use App\Support\BusinessName;

/**
 * Turns the `mail_settings` row into live mail config.
 *
 * This exists because the admin panel owns the SMTP account but Laravel reads
 * it from `config/mail.php`. Rather than teach every send site about the
 * table, the config is overwritten once, immediately before the mail manager
 * builds a transport — see MailServiceProvider for why that moment and not
 * `boot()`.
 *
 * No row means no writes at all: `.env` keeps whatever it had, which is how
 * local `MAIL_MAILER=log` and the test suite's `array` mailer survive this
 * class existing.
 */
final class MailConfigurator
{
    public function __construct(
        private readonly MailSettingRepositoryContract $settings,
    ) {}

    public function apply(): void
    {
        // The mail header, footer and default sender all print these two.
        $business = BusinessName::current();
        config(['app.name' => $business]);

        if (in_array(config('mail.from.name'), [null, '', 'Laravel'], true)) {
            config(['mail.from.name' => $business]);
        }

        $row = $this->settings->current();

        if ($row === null) {
            return;
        }

        $mailer = (string) $row->mailer;

        config([
            'mail.default' => $mailer,
            "mail.mailers.{$mailer}.transport" => 'smtp',
            "mail.mailers.{$mailer}.host" => $row->host,
            "mail.mailers.{$mailer}.port" => $row->port,
            // Laravel 11+ reads `scheme`; `encryption` is still honoured by the
            // SMTP transport factory, so both are set rather than guessing
            // which one this version prefers.
            "mail.mailers.{$mailer}.scheme" => $row->encryption === 'ssl' ? 'smtps' : 'smtp',
            "mail.mailers.{$mailer}.encryption" => $row->encryption,
            "mail.mailers.{$mailer}.username" => $row->hasCredentials() ? $row->username : null,
            "mail.mailers.{$mailer}.password" => $row->hasCredentials() ? $row->password : null,
            'mail.from.address' => $row->from_address,
            'mail.from.name' => $row->from_name,
        ]);
    }
}
