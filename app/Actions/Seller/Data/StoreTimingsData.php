<?php

declare(strict_types=1);

namespace App\Actions\Seller\Data;

use App\Actions\Seller\Data\Concerns\NormalisesWallClock;
use App\Support\Money;

/**
 * Trading hours and order floor. Times are IST wall-clock, stored as `time`
 * columns; an overnight window (opens 18:00, closes 02:00) is legitimate and
 * Seller::isOpenNow() already handles it.
 */
final readonly class StoreTimingsData
{
    use NormalisesWallClock;

    public function __construct(
        public string $opensAt,
        public string $closesAt,
        public ?Money $minOrder,
    ) {}

    /** @param  array<string, mixed>  $input */
    public static function fromArray(array $input): self
    {
        $minOrder = trim((string) ($input['min_order_rupees'] ?? ''));

        return new self(
            opensAt: self::wallClock($input['opens_at']),
            closesAt: self::wallClock($input['closes_at']),
            minOrder: $minOrder === '' ? null : Money::fromRupees($minOrder),
        );
    }

    /** @return array<string, mixed> */
    public function toAttributes(): array
    {
        return [
            'opens_at' => $this->opensAt,
            'closes_at' => $this->closesAt,
            'min_order_paise' => $this->minOrder?->toPaise(),
        ];
    }
}
