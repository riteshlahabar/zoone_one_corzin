<?php

declare(strict_types=1);

namespace App\Actions\Banner\Data;

use App\Enums\HomeBannerLinkType;
use App\Support\IstDate;
use Carbon\CarbonImmutable;

/** A home banner's fields, already validated by the screen or the import. */
final readonly class HomeBannerData
{
    public function __construct(
        public ?string $title,
        public HomeBannerLinkType $linkType,
        public ?int $linkTargetId,
        public ?string $linkUrl,
        public int $sortOrder,
        public bool $isActive,
        public ?CarbonImmutable $startsAt,
        public ?CarbonImmutable $endsAt,
    ) {}

    /** @param  array<string, mixed>  $values  form or import row; '—' counts as blank */
    public static function fromArray(array $values): self
    {
        $text = function (string $key) use ($values): ?string {
            $value = trim((string) ($values[$key] ?? ''));

            return $value === '' || $value === '—' ? null : $value;
        };
        $type = HomeBannerLinkType::fromInput((string) $text('link_type')) ?? HomeBannerLinkType::None;
        $active = $values['is_active'] ?? true;

        return new self(
            title: $text('title'),
            linkType: $type,
            linkTargetId: $type->needsTarget() && $text('link_target_id') !== null ? (int) $text('link_target_id') : null,
            linkUrl: $type === HomeBannerLinkType::Url ? $text('link_url') : null,
            sortOrder: (int) str_replace(',', '', (string) ($text('sort_order') ?? '0')),
            isActive: is_bool($active) ? $active : in_array(strtolower(trim((string) $active)), ['1', 'yes', 'true', 'on'], true),
            startsAt: IstDate::parse($text('starts_at')),
            endsAt: IstDate::parse($text('ends_at')),
        );
    }

    /** @return array<string, mixed> */
    public function toAttributes(): array
    {
        return [
            'title' => $this->title,
            'link_type' => $this->linkType,
            'link_target_id' => $this->linkTargetId,
            'link_url' => $this->linkUrl,
            'sort_order' => max(0, $this->sortOrder),
            'is_active' => $this->isActive,
            'starts_at' => $this->startsAt?->format('Y-m-d H:i:s'),
            'ends_at' => $this->endsAt?->format('Y-m-d H:i:s'),
        ];
    }
}
