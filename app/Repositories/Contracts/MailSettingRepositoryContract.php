<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\MailSetting;

/**
 * The one `mail_settings` row, or null when the marketplace has not been given
 * an SMTP account yet and mail still follows the environment.
 */
interface MailSettingRepositoryContract
{
    /**
     * Null means "not configured", and callers must treat that as "leave the
     * environment alone" rather than as an error — the app has to boot on a
     * fresh database, before any migration has run and before an operator has
     * opened the screen.
     */
    public function current(): ?MailSetting;

    /**
     * Drops the memo held for this request, so a save is seen by the very next
     * send instead of the request after it. Called by SaveMailSettingsAction
     * and by nothing else.
     */
    public function forget(): void;
}
