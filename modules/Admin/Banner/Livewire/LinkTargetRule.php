<?php

declare(strict_types=1);

namespace Modules\Admin\Banner\Livewire;

use App\Enums\HomeBannerLinkType;
use App\Repositories\Contracts\BannerLinkTargetRepositoryContract;
use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Checks a banner's link against its link type: a store / category / offer
 * id must be one of the real records offered, and a custom URL must be
 * http(s) or a site path (`/offers`, never `//host` or `javascript:`).
 * Runs on an empty value too (implicit), because "required" depends on the
 * link type. Shared by the form ($prefix 'form.') and the import ('').
 */
final class LinkTargetRule implements DataAwareRule, ValidationRule
{
    public const URL_PATTERN = '#^(https?://[^\s/?\#@]+[^\s]*|/(?![/\\\\])[^\s]*)$#i';

    public bool $implicit = true;

    /** @var array<string, mixed> */
    private array $data = [];

    /** @param  'target'|'url'  $field */
    public function __construct(private readonly string $field, private readonly string $prefix = '') {}

    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $type = HomeBannerLinkType::fromInput((string) data_get($this->data, $this->prefix.'link_type', ''));
        $value = trim((string) $value);
        $blank = $value === '' || $value === '—';

        if ($type === null) {
            return; // link_type's own rule reports it.
        }

        if ($this->field === 'url') {
            if ($type !== HomeBannerLinkType::Url) {
                return;
            }

            if ($blank) {
                $fail('Enter the link, e.g. https://example.com/sale or /offers.');
            } elseif (mb_strlen($value) > 255) {
                $fail('Keep the link under 255 characters.');
            } elseif (preg_match(self::URL_PATTERN, $value) !== 1) {
                $fail('The link must start with http://, https:// or / (a page on this site), e.g. /offers.');
            }

            return;
        }

        if (! $type->needsTarget()) {
            return;
        }

        $noun = strtolower($type->label());

        if ($blank) {
            $fail("Choose the {$noun} this banner opens.");
        } elseif (! ctype_digit($value) || app(BannerLinkTargetRepositoryContract::class)->label($type, (int) $value) === null) {
            $fail("That {$noun} is not available to link to. Choose one from the list.");
        }
    }
}
