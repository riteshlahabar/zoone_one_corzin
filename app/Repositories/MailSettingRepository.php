<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\MailSetting;
use App\Repositories\Contracts\MailSettingRepositoryContract;
use Throwable;

/**
 * Finds the single SMTP row.
 *
 * The try/catch is not defensive padding. This repository is reached from the
 * container callback that configures the mailer, which can run during
 * `migrate`, during `config:cache` and on a database that has no
 * `mail_settings` table yet. A query exception there would break `artisan`
 * itself — including the very migration that creates the table. Falling back
 * to the environment is the only safe answer, so the failure is swallowed
 * rather than raised.
 */
final class MailSettingRepository implements MailSettingRepositoryContract
{
    private bool $loaded = false;

    private ?MailSetting $cached = null;

    public function current(): ?MailSetting
    {
        // Memoised per request: the mailer may be rebuilt several times in one
        // queue worker tick, and the row cannot change mid-request.
        if ($this->loaded) {
            return $this->cached;
        }

        $this->loaded = true;

        try {
            $this->cached = MailSetting::query()->orderBy('id')->first();
        } catch (Throwable) {
            $this->cached = null;
        }

        return $this->cached;
    }

    /** Drops the memo so a save inside this request is seen by the next send. */
    public function forget(): void
    {
        $this->loaded = false;
        $this->cached = null;
    }
}
