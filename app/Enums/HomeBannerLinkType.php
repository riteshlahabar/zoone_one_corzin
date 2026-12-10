<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/** Where a home banner sends a shopper who clicks it. */
enum HomeBannerLinkType: string
{
    use HasOptions;

    case None = 'none';

    case Store = 'store';

    case Category = 'category';

    case Offer = 'offer';

    case Url = 'url';

    public function label(): string
    {
        return match ($this) {
            self::None => 'No link',
            self::Store => 'Store',
            self::Category => 'Category',
            self::Offer => 'Offer',
            self::Url => 'Custom URL',
        };
    }

    /** Store, category and offer point at a real record by id. */
    public function needsTarget(): bool
    {
        return in_array($this, [self::Store, self::Category, self::Offer], true);
    }

    /** Accepts the stored value or the label, any case — for imports. */
    public static function fromInput(string $input): ?self
    {
        $input = strtolower(trim($input));

        foreach (self::cases() as $case) {
            if ($input === $case->value || $input === strtolower($case->label())) {
                return $case;
            }
        }

        return null;
    }
}
