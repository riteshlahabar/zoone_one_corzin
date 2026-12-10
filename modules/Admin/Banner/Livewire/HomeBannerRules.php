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

    /** @return array<string, list<mixed>> */
    public static function rules(bool $creating, bool $hasStart = false): array
    {
        $mimes = SaveHomeBannerAction::MIMES;

        return [
            'form.image' => [
                $creating ? 'required' : 'nullable',
                'file', 'image',
                'mimes:'.implode(',', $mimes),
                'mimetypes:image/jpeg,image/png,image/webp',
                'max:'.SaveHomeBannerAction::MAX_KILOBYTES,
            ],
            'form.title' => ['nullable', 'string', 'max:80'],
            'form.link_type' => ['required', Rule::enum(HomeBannerLinkType::class)],
            'form.link_target_id' => [new LinkTargetRule('target', 'form.')],
            'form.link_url' => [new LinkTargetRule('url', 'form.')],
            'form.sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
            'form.is_active' => ['boolean'],
            'form.starts_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'form.ends_at' => ['nullable', 'date_format:Y-m-d\TH:i', ...($hasStart ? ['after:form.starts_at'] : [])],
        ];
    }

    /** @return array<string, string> */
    public static function messages(): array
    {
        return [
            'form.image.required' => 'Choose the banner image.',
            'form.image.file' => 'The image did not upload. Choose the file again.',
            'form.image.image' => 'The banner must be an image.',
            'form.image.mimes' => 'Upload the banner as a JPG, PNG or WebP image.',
            'form.image.mimetypes' => 'Upload the banner as a JPG, PNG or WebP image.',
            'form.image.max' => 'The banner image must be 2 MB or smaller.',
            'form.image.uploaded' => 'The image did not upload. It must be 2 MB or smaller.',
            'form.title.max' => 'Keep the title under 80 characters.',
            'form.link_type.required' => 'Choose where the banner links to, or "No link".',
            'form.link_type.enum' => 'Choose a link type from the list.',
            'form.sort_order.required' => 'Enter a sort order, e.g. 1. Lower numbers show first.',
            'form.sort_order.integer' => 'The sort order must be a whole number.',
            'form.sort_order.min' => 'The sort order cannot be negative.',
            'form.sort_order.max' => 'The sort order must be 9999 or less.',
            'form.starts_at.date_format' => 'Enter the start as a date and time.',
            'form.ends_at.date_format' => 'Enter the end as a date and time.',
            'form.ends_at.after' => 'The end must be after the start.',
        ];
    }
}
