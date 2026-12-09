<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum ReviewStatus: string
{
    use HasOptions;

    /** 1–3★, waiting for an admin. Not public, not in any average. */
    case Pending = 'pending';

    /** Public and counted in the store and product averages. */
    case Published = 'published';

    /** Taken down by an admin, with a reason. */
    case Hidden = 'hidden';

    /** Ratings at or above this go live without a check (decided 09-12-2026). */
    public const AUTO_PUBLISH_FROM = 4;

    public static function forNewRating(int $rating): self
    {
        return $rating >= self::AUTO_PUBLISH_FROM ? self::Published : self::Pending;
    }

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Awaiting check',
            self::Published => 'Published',
            self::Hidden => 'Hidden',
        };
    }

    public function colour(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Published => 'success',
            self::Hidden => 'danger',
        };
    }
}
