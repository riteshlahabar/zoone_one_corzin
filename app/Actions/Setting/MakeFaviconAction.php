<?php

declare(strict_types=1);

namespace App\Actions\Setting;

use App\Exceptions\PictureRefusedException;
use App\Pictures\PictureCanvas;
use App\Pictures\PictureEncoder;
use App\Pictures\PicturePurpose;
use App\Pictures\PictureStore;
use App\Pictures\ReducedPicture;
use GdImage;
use Illuminate\Http\UploadedFile;

/**
 * Turns an uploaded PNG or JPG into the favicon: one square PNG of at most
 * 192 px, holding the whole picture. The space around a wide or tall picture
 * is transparent for a PNG and white for a JPG. A smaller picture keeps its
 * size, as enlarging it would only blur it. Nothing is written here.
 */
final class MakeFaviconAction
{
    public function __construct(
        private readonly PictureStore $pictures,
        private readonly PictureCanvas $canvas,
        private readonly PictureEncoder $encoder,
    ) {}

    /** @throws PictureRefusedException about this file, when it cannot be read */
    public function handle(UploadedFile $file): ReducedPicture
    {
        $small = $this->pictures->prepare($file, PicturePurpose::Favicon);
        $image = imagecreatefromstring($small->bytes);

        if (! $image instanceof GdImage) {
            throw PictureRefusedException::unreadable()->about($file);
        }

        $square = $this->canvas->square($image, white: $small->extension === 'jpg');

        return $this->encoder->encode($square, IMAGETYPE_PNG, PicturePurpose::Favicon);
    }
}
