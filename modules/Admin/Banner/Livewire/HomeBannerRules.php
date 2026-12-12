<?php

declare(strict_types=1);

namespace Modules\Admin\Banner\Livewire;

use App\Actions\Banner\SaveHomeBannerAction;
use App\Enums\HomeBannerLinkType;
use Illuminate\Validation\Rule;

/** Validation for the home banner form, one message per field and rule. */
final class HomeBannerRules
{
    public const RECOMMENDED_SIZE = '1200 × 900 px (4:3)';

    public const RECOMMENDED_MOBILE_SIZE = '720 × 1280 px (9:16)';

    /** @return array<string, list<mixed>> */
    public static function rules(bool $creating): array
    {
        $image = [
            'file', 'image',
            'mimes:'.implode(',', SaveHomeBannerAction::MIMES),
            'mimetypes:image/jpeg,image/png,image/webp',
            'max:'.SaveHomeBannerAction::MAX_KILOBYTES,
        ];

        return [
            'form.image' => [$creating ? 'required' : 'nullable', ...$image],
            'form.mobile_image' => ['nullable', ...$image],
            'form.link_type' => ['required', Rule::enum(HomeBannerLinkType::class)],
            'form.link_target_id' => [new LinkTargetRule('target', 'form.')],
            'form.link_url' => [new LinkTargetRule('url', 'form.')],
            'form.sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
            'form.is_active' => ['boolean'],
        ];
    }

    /** @return array<string, string> */
    public static function messages(): array
    {
        return [
            'form.image.required' => 'Choose the desktop banner image.',
            ...self::imageMessages('image', 'desktop'),
            ...self::imageMessages('mobile_image', 'mobile'),
            'form.link_type.required' => 'Choose where the banner links to, or "No link".',
            'form.link_type.enum' => 'Choose a link type from the list.',
            'form.sort_order.required' => 'Enter a sort order, e.g. 1. Lower numbers show first.',
            'form.sort_order.integer' => 'The sort order must be a whole number.',
            'form.sort_order.min' => 'The sort order cannot be negative.',
            'form.sort_order.max' => 'The sort order must be 9999 or less.',
        ];
    }

    /** @return array<string, string> */
    private static function imageMessages(string $key, string $which): array
    {
        return [
            "form.{$key}.file" => 'The image did not upload. Choose the file again.',
            "form.{$key}.image" => "The {$which} banner must be an image.",
            "form.{$key}.mimes" => "Upload the {$which} banner as a JPG, PNG or WebP image.",
            "form.{$key}.mimetypes" => "Upload the {$which} banner as a JPG, PNG or WebP image.",
            "form.{$key}.max" => "The {$which} banner image must be 2 MB or smaller.",
            "form.{$key}.uploaded" => 'The image did not upload. It must be 2 MB or smaller.',
        ];
    }
}
