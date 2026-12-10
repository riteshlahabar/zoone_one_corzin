<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Enums\HomeBannerLinkType;

/** The real records a home banner may link to: stores, categories, offers. */
interface BannerLinkTargetRepositoryContract
{
    /**
     * id => label for the type's select box. Empty for none and url.
     *
     * @return array<int, string>
     */
    public function options(HomeBannerLinkType $type): array;

    /** The label of one target, or null when it no longer qualifies. */
    public function label(HomeBannerLinkType $type, int $id): ?string;
}
