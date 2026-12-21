<?php

declare(strict_types=1);

namespace App\ShopQr;

use App\Exceptions\PictureRefusedException;
use App\Pictures\PictureCanvas;
use App\Repositories\Contracts\BusinessSettingRepositoryContract;
use App\Support\BrandImages;
use Illuminate\Support\Facades\Storage;

/**
 * The marketplace logo for a PDF: the upload from Business settings, else the
 * bundled one, as a PNG on white. Read from disk, because the PDF maker loads
 * nothing over the web, and flattened, because WebP and transparency are slow
 * or unsupported there.
 */
final class PosterLogo
{
    private const MAX_SIDE = 800;

    public function __construct(
        private readonly BusinessSettingRepositoryContract $settings,
        private readonly PictureCanvas $canvas,
    ) {}

    /** A data URI, or null when no logo can be read; the poster then prints the name. */
    public function dataUri(): ?string
    {
        $file = $this->file();
        $info = is_file($file) ? @getimagesize($file) : false;

        if ($info === false) {
            return null;
        }

        try {
            $image = $this->canvas->open($file, $info[2]);
        } catch (PictureRefusedException) {
            return null;
        }

        ob_start();
        imagepng($this->canvas->onWhite($this->canvas->fit($image, self::MAX_SIDE)));

        return 'data:image/png;base64,'.base64_encode((string) ob_get_clean());
    }

    private function file(): string
    {
        $path = $this->settings->current()->logo_path;
        $disk = Storage::disk('local');

        return filled($path) && $disk->exists($path)
            ? $disk->path($path)
            : public_path(BrandImages::BUNDLED_LOGO);
    }
}
