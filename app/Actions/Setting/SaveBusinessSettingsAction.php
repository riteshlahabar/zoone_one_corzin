<?php

declare(strict_types=1);

namespace App\Actions\Setting;

use App\Actions\Setting\Data\BusinessSettingsData;
use App\Actions\Setting\Data\PictureChange;
use App\Models\BusinessSetting;
use App\Pictures\PicturePurpose;
use App\Pictures\PictureStore;
use App\Pictures\ReducedPicture;
use App\Repositories\Contracts\BusinessSettingRepositoryContract;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Writes the single business settings row, and its pictures with it: the
 * logo, the favicon and the footer's own logo.
 *
 * Each picture goes to the private `local` disk under a random name and is
 * served by the storefront's brand routes — no `storage:link` needed on
 * shared hosting, and the file name is never chosen by the uploader. An old
 * file is deleted once the row no longer uses it, replaced or removed
 * (rule 5); if the save fails, the new files go instead.
 */
final class SaveBusinessSettingsAction
{
    public const LOGO_DIR = 'branding';

    private const DISK = 'local';

    private const PICTURE_COLUMNS = ['logo_path', 'favicon_path', 'footer_logo_path'];

    public function __construct(
        private readonly BusinessSettingRepositoryContract $settings,
        private readonly PictureStore $pictures,
        private readonly MakeFaviconAction $makeFavicon,
    ) {}

    public function handle(
        BusinessSettingsData $data,
        ?UploadedFile $logo = null,
        bool $removeLogo = false,
        ?UploadedFile $favicon = null,
        bool $removeFavicon = false,
        PictureChange $footerLogo = new PictureChange,
    ): BusinessSetting {
        $row = $this->settings->stored() ?? new BusinessSetting;
        $old = $row->only(self::PICTURE_COLUMNS);

        // All made before anything is written, so a refused picture leaves no file behind.
        $new = array_filter([
            'logo_path' => $this->prepareLogo($logo),
            // Requirement 11.4: always stored as a square PNG.
            'favicon_path' => $favicon === null ? null : $this->makeFavicon->handle($favicon),
            'footer_logo_path' => $this->prepareLogo($footerLogo->file),
        ]);
        $removed = array_filter([
            'logo_path' => $removeLogo,
            'favicon_path' => $removeFavicon,
            'footer_logo_path' => $footerLogo->remove,
        ]);

        $row->fill([...$data->toAttributes(), ...array_fill_keys(array_keys($removed), null)]);
        $this->saveWithPictures($row, $new);

        // Before the old files go, so no page still points at a deleted one.
        $this->settings->forget();

        $current = $row->only(self::PICTURE_COLUMNS);
        Storage::disk(self::DISK)->delete(array_diff(array_filter($old), array_filter($current)));

        Log::info('Business settings saved.', [
            'admin_id' => auth()->id(),
            'seller_signup_enabled' => $row->seller_signup_enabled,
            'maintenance_enabled' => $row->maintenance_enabled,
            'logo_changed' => $old['logo_path'] !== $current['logo_path'],
            'favicon_changed' => $old['favicon_path'] !== $current['favicon_path'],
            'footer_logo_changed' => $old['footer_logo_path'] !== $current['footer_logo_path'],
        ]);

        return $row;
    }

    private function prepareLogo(?UploadedFile $file): ?ReducedPicture
    {
        return $file === null ? null : $this->pictures->prepare($file, PicturePurpose::BusinessLogo);
    }

    /** @param  array<string, ReducedPicture>  $pictures  column => its new picture */
    private function saveWithPictures(BusinessSetting $row, array $pictures): void
    {
        $written = [];

        try {
            foreach ($pictures as $column => $picture) {
                $row->{$column} = $written[] = $this->pictures->write($picture, self::DISK, self::LOGO_DIR);
            }

            $row->save();
        } catch (Throwable $e) {
            Storage::disk(self::DISK)->delete($written);

            throw $e;
        }
    }
}
