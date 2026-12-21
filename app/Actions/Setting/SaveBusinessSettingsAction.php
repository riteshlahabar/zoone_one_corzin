<?php

declare(strict_types=1);

namespace App\Actions\Setting;

use App\Actions\Setting\Data\BusinessSettingsData;
use App\Models\BusinessSetting;
use App\Pictures\PicturePurpose;
use App\Pictures\PictureStore;
use App\Repositories\Contracts\BusinessSettingRepositoryContract;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Writes the single business settings row, and the logo with it.
 *
 * The logo goes to the private `local` disk under a random name and is
 * served by the storefront's brand-logo route — no `storage:link` needed on
 * shared hosting, and the file name is never chosen by the uploader. The old
 * file is deleted once the new one is stored, or when the logo is removed
 * (rule 5) — the bundled logo then shows.
 */
final class SaveBusinessSettingsAction
{
    public const LOGO_DIR = 'branding';

    public function __construct(
        private readonly BusinessSettingRepositoryContract $settings,
        private readonly PictureStore $pictures,
        private readonly MakeFaviconAction $makeFavicon,
    ) {}

    public function handle(BusinessSettingsData $data, ?UploadedFile $logo = null, bool $removeLogo = false, ?UploadedFile $favicon = null, bool $removeFavicon = false): BusinessSetting
    {
        $row = $this->settings->stored() ?? new BusinessSetting;
        $oldLogo = $row->logo_path;
        $oldFavicon = $row->favicon_path;

        // Made before anything is written, so a refused favicon leaves no new logo behind.
        $icon = $favicon === null ? null : $this->makeFavicon->handle($favicon);

        $row->fill($data->toAttributes());

        if ($logo !== null) {
            $row->logo_path = $this->pictures->store($logo, PicturePurpose::BusinessLogo, 'local', self::LOGO_DIR);
        } elseif ($removeLogo) {
            $row->logo_path = null;
        }

        // Requirement 11.4: the favicon is the other editable branding image,
        // always stored as a square PNG.
        if ($icon !== null) {
            $row->favicon_path = $this->pictures->write($icon, 'local', self::LOGO_DIR);
        } elseif ($removeFavicon) {
            $row->favicon_path = null;
        }

        $row->save();

        // Before the old files go, so no page still points at a deleted one.
        $this->settings->forget();

        if ($oldLogo !== null && $oldLogo !== $row->logo_path) {
            Storage::disk('local')->delete($oldLogo);
        }

        if ($oldFavicon !== null && $oldFavicon !== $row->favicon_path) {
            Storage::disk('local')->delete($oldFavicon);
        }

        Log::info('Business settings saved.', [
            'admin_id' => auth()->id(),
            'seller_signup_enabled' => $row->seller_signup_enabled,
            'maintenance_enabled' => $row->maintenance_enabled,
            'logo_changed' => $oldLogo !== $row->logo_path,
            'favicon_changed' => $oldFavicon !== $row->favicon_path,
        ]);

        return $row;
    }
}
