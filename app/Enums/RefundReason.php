<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/** Why a customer asks for money back on a delivered order. */
enum RefundReason: string
{
    use HasOptions;

    case Damaged = 'damaged';

    case WrongItem = 'wrong_item';

    case MissingItem = 'missing_item';

    case QualityIssue = 'quality_issue';

    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Damaged => 'Arrived damaged',
            self::WrongItem => 'Wrong item sent',
            self::MissingItem => 'Item missing',
            self::QualityIssue => 'Quality not as expected',
            self::Other => 'Something else',
        };
    }
}
