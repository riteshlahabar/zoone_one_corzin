<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/** Why a customer raises a refund / return request. The list is the design's. */
enum RefundReason: string
{
    use HasOptions;

    case Damaged = 'damaged';

    case WrongItem = 'wrong_item';

    case MissingItem = 'missing_item';

    case SizeFit = 'size_fit';

    case NotAsDescribed = 'not_as_described';

    case ChangedMind = 'changed_mind';

    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Damaged => 'Damaged or defective item',
            self::WrongItem => 'Wrong item received',
            self::MissingItem => 'Item missing from package',
            self::SizeFit => 'Size or fit issue',
            self::NotAsDescribed => 'Product not as described',
            self::ChangedMind => 'Changed my mind',
            self::Other => 'Other',
        };
    }
}
