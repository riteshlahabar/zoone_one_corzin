<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * The only grounds on which an admin may hide a review. A genuine bad review
 * is not one of them: India's consumer e-commerce rules and BIS IS 19000:2022
 * say honest negative reviews must not be suppressed.
 */
enum ReviewHideReason: string
{
    use HasOptions;

    case Abusive = 'abusive';
    case Fake = 'fake';
    case Spam = 'spam';
    case OffTopic = 'off_topic';

    public function label(): string
    {
        return match ($this) {
            self::Abusive => 'Abusive or offensive language',
            self::Fake => 'Fake or not a genuine purchase',
            self::Spam => 'Spam or advertising',
            self::OffTopic => 'Not about the product or store',
        };
    }
}
