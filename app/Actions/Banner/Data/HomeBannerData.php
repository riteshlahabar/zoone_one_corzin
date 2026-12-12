<?php

declare(strict_types=1);

namespace App\Actions\Banner\Data;

use App\Enums\HomeBannerLinkType;

/** A home banner's fields (images travel separately), already validated by the screen. */
final readonly class HomeBannerData
{
    public function __construct(
        public HomeBannerLinkType $linkType,
        public ?int $linkTargetId,
        public ?string $linkUrl,
        public int $sortOrder,
        public bool $isActive,
    ) {}

    /** @param  array<string, mixed>  $values  form values */
    public static function fromArray(array $values): self
    {
        $text = function (string $key) use ($values): ?string {
            $value = trim((string) ($values[$key] ?? ''));

            return $value === '' ? null : $value;
        };

        $type = HomeBannerLinkType::fromInput((string) $text('link_type')) ?? HomeBannerLinkType::None;
        $active = $values['is_active'] ?? true;

        return new self(
            linkType: $type,
            linkTargetId: $type->needsTarget() && $text('link_target_id') !== null ? (int) $text('link_target_id') : null,
            linkUrl: $type === HomeBannerLinkType::Url ? $text('link_url') : null,
            sortOrder: (int) ($text('sort_order') ?? '0'),
            isActive: is_bool($active) ? $active : in_array(strtolower(trim((string) $active)), ['1', 'yes', 'true', 'on'], true),
        );
    }

    /** @return array<string, mixed> */
    public function toAttributes(): array
    {
        return [
            'link_type' => $this->linkType,
            'link_target_id' => $this->linkTargetId,
            'link_url' => $this->linkUrl,
            'sort_order' => max(0, $this->sortOrder),
            'is_active' => $this->isActive,
        ];
    }
}
