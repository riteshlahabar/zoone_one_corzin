<?php

declare(strict_types=1);

namespace Modules\Admin\Banner\Livewire;

use App\Actions\Banner\SaveHomeBannerAction;
use App\Pictures\PicturePurpose;
use App\Rules\MinImageSize;
use App\Rules\ProcessablePicture;

/** Validation for the page banner form, one message per field and rule. */
final class PageBannerRules
{
    /** The heroes are up to 1224 px wide and 330–380 px tall; Categories runs the full width of the screen. */
    public const RECOMMENDED_SIZE = '1920 × 540 px';

    /** A phone's hero is close to square. */
    public const RECOMMENDED_MOBILE_SIZE = '1080 × 1080 px (square)';

    public const MIN_SIZE = [1200, 340];

    public const MIN_MOBILE_SIZE = [640, 640];

    /** @return array<string, list<mixed>> */
    public static function rules(bool $needsImage): array
    {
        $image = [
            'file', 'image',
            'mimes:'.implode(',', SaveHomeBannerAction::MIMES),
            'mimetypes:image/jpeg,image/png,image/webp',
            'max:'.SaveHomeBannerAction::MAX_KILOBYTES,
        ];

        return [
            'form.image' => [$needsImage ? 'required' : 'nullable', ...$image, new MinImageSize(...self::MIN_SIZE, label: 'The desktop banner'), new ProcessablePicture(PicturePurpose::BannerDesktop)],
            'form.mobile_image' => ['nullable', ...$image, new MinImageSize(...self::MIN_MOBILE_SIZE, label: 'The mobile banner'), new ProcessablePicture(PicturePurpose::BannerMobile)],
            'form.is_active' => ['boolean'],
        ];
    }

    /** @return array<string, string> */
    public static function messages(): array
    {
        return [
            'form.image.required' => 'Choose the desktop image, or switch the banner off.',
            ...HomeBannerRules::imageMessages('image', 'desktop'),
            ...HomeBannerRules::imageMessages('mobile_image', 'mobile'),
            'form.is_active.boolean' => 'Switch the banner on or off.',
        ];
    }
}
