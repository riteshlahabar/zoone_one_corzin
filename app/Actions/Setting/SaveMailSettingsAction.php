<?php

declare(strict_types=1);

namespace App\Actions\Setting;

use App\Actions\Setting\Data\MailSettingsData;
use App\Models\MailSetting;
use App\Repositories\Contracts\MailSettingRepositoryContract;
use Illuminate\Support\Facades\Log;

/**
 * Writes the marketplace's SMTP account. One row: this updates the existing
 * one or creates the first, and never inserts a second.
 *
 * `mailer` is set here rather than posted. The transport is always SMTP from
 * the panel — `log` and `array` are developer settings that belong in `.env`,
 * and an operator who could choose `log` from a browser would silently turn
 * every OTP mail into a file nobody reads, locking the storefront out.
 */
final class SaveMailSettingsAction
{
    public function __construct(
        private readonly MailSettingRepositoryContract $settings,
    ) {}

    public function handle(MailSettingsData $data): MailSetting
    {
        $row = $this->settings->current() ?? new MailSetting;

        $row->fill([
            'mailer' => 'smtp',
            'host' => $data->host,
            'port' => $data->port,
            'encryption' => $data->encryption,
            'username' => $data->username,
            'from_address' => $data->fromAddress,
            'from_name' => $data->fromName,
        ]);

        // Absent means "unchanged", so the stored secret survives an edit that
        // only touches the host or the port. See MailSettingsData.
        if ($data->changesPassword()) {
            $row->password = $data->password === '' ? null : $data->password;
        }

        $row->save();

        // The memo is per-request, so a Send-test click in this same request
        // would otherwise authenticate with the previous host.
        $this->settings->forget();

        // Who repointed outbound mail, and when. The one audit trail that
        // matters here: whoever owns this row can read every OTP the platform
        // sends, which is why docs/security-mail-settings.md treats it as an
        // authentication surface rather than a preference.
        Log::info('Mail settings saved.', [
            'admin_id' => auth()->id(),
            'host' => $row->host,
            'port' => $row->port,
            'from_address' => $row->from_address,
            'password_changed' => $data->changesPassword(),
        ]);

        return $row;
    }
}
