<?php

declare(strict_types=1);

namespace Modules\Admin\Banner\Livewire;

use App\Actions\Banner\SaveHomeBannerAction;
use App\Enums\HomeBannerLinkType;
use App\Repositories\Contracts\HomeBannerRepositoryContract;
use App\Support\IstDate;
use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Throwable;

/**
 * Import rows for the home banner list. Images cannot travel in a sheet:
 * a row whose id is an existing banner updates its fields and keeps its
 * image; any other row must name an existing `banners/…` file in
 * image_path (as the export writes it), which is copied for the new banner.
 * '—' (the export's blank) counts as empty.
 */
final class HomeBannerImportRules
{
    public const COLUMNS = ['id', 'image_path', 'title', 'link_type', 'link_target_id', 'link_url', 'sort_order', 'active', 'starts_at', 'ends_at'];

    /** @return array<string, list<mixed>> */
    public static function rules(): array
    {
        return [
            'id' => ['nullable'],
            'image_path' => ['nullable', self::imagePath()],
            'title' => ['nullable', 'string', 'max:80'],
            'link_type' => ['required', fn (string $a, mixed $v, Closure $fail) => HomeBannerLinkType::fromInput((string) $v) === null
                ? $fail('Link type must be one of: none, store, category, offer, url.') : null],
            'link_target_id' => [new LinkTargetRule('target')],
            'link_url' => [new LinkTargetRule('url')],
            'sort_order' => ['required', 'regex:/^[0-9,]{1,5}$/'],
            'active' => ['nullable', 'in:0,1,yes,no,true,false,Yes,No,TRUE,FALSE'],
            'starts_at' => ['nullable', self::dateTime('start')],
            'ends_at' => ['nullable', self::dateTime('end')],
        ];
    }

    /** @return array<string, string> */
    public static function messages(): array
    {
        return [
            'title.max' => 'Keep the title under 80 characters.',
            'link_type.required' => 'Enter a link type: none, store, category, offer or url.',
            'sort_order.required' => 'Enter a sort order, e.g. 1.',
            'sort_order.regex' => 'The sort order must be a whole number from 0 to 9999.',
            'active.in' => 'Active must be Yes or No.',
        ];
    }

    /** True when $id names an existing banner (the row updates it). */
    public static function isExistingBanner(mixed $id): bool
    {
        $id = trim((string) $id);

        return ctype_digit($id) && app(HomeBannerRepositoryContract::class)->find((int) $id) !== null;
    }

    private static function imagePath(): object
    {
        return new class implements DataAwareRule, ValidationRule
        {
            public bool $implicit = true;

            private array $data = [];

            public function setData(array $data): static
            {
                $this->data = $data;

                return $this;
            }

            public function validate(string $attribute, mixed $value, Closure $fail): void
            {
                if (HomeBannerImportRules::isExistingBanner($this->data['id'] ?? '')) {
                    return;
                }

                if (! SaveHomeBannerAction::isStoredImagePath(trim((string) $value))) {
                    $fail('New banners need image_path naming an existing banners/ file. Upload new images from the banner form.');
                }
            }
        };
    }

    private static function dateTime(string $which): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($which): void {
            $value = trim((string) $value);

            if ($value === '' || $value === '—') {
                return;
            }

            try {
                IstDate::parse($value);
            } catch (Throwable) {
                $fail("Enter the {$which} as dd-mm-yyyy HH:mm, e.g. 25-12-2026 09:00.");
            }
        };
    }
}
