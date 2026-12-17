<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire\Concerns;

use App\Actions\Catalog\SaveItemPhotosAction;
use App\Pictures\PicturePurpose;
use App\Pictures\PictureStore;
use App\Rules\ProcessablePicture;

/** What a product, service or variation photo may be, with one message per rule. */
trait ValidatesItemPhotos
{
    private const PHOTO_MIMES = 'jpg,jpeg,png,webp';

    private const PHOTO_MAX_KB = PictureStore::MAX_KILOBYTES;

    /** @return array<string, mixed> */
    private function photoRules(): array
    {
        return [
            'photoOrder' => ['array', 'max:'.SaveItemPhotosAction::MAX],
            'newPhotos.*' => $this->photoFileRule(),
        ];
    }

    /** @return array<string, string> */
    private function photoMessages(): array
    {
        return [
            'photoOrder.max' => 'An item can have at most '.SaveItemPhotosAction::MAX.' photos.',
            ...collect($this->photoFileMessages('This photo'))
                ->mapWithKeys(fn (string $text, string $key) => [str_replace('photo.', 'newPhotos.*.', $key) => $text])
                ->all(),
        ];
    }

    /** @return list<mixed> */
    private function photoFileRule(): array
    {
        return ['file', 'mimes:'.self::PHOTO_MIMES, 'mimetypes:image/jpeg,image/png,image/webp', 'max:'.self::PHOTO_MAX_KB, new ProcessablePicture(PicturePurpose::ItemPhoto)];
    }

    /** @return array<string, string> */
    private function photoFileMessages(string $name): array
    {
        $type = "\"{$name}\" must be a JPG, PNG or WEBP image.";

        return [
            'photo.file' => "\"{$name}\" did not upload. Try choosing it again.",
            'photo.mimes' => $type,
            'photo.mimetypes' => $type,
            'photo.max' => "\"{$name}\" is larger than 10 MB. Choose a smaller photo.",
        ];
    }
}
