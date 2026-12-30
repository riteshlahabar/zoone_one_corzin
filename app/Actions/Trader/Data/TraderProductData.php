<?php

declare(strict_types=1);

namespace App\Actions\Trader\Data;

use App\Enums\ProduceGrade;
use App\Enums\TradeStock;
use App\Enums\TradeUnit;
use App\Trader\TraderProductRules;

/** One checked product of a trader. No price from means "Ask for price". */
final readonly class TraderProductData
{
    /** @param  ?bool  $isActive  null keeps it as it is; a new product is active */
    public function __construct(
        public string $name,
        public ?string $sizeVariety,
        public ProduceGrade $grade,
        public ?int $priceFromPaise,
        public ?int $priceToPaise,
        public ?TradeUnit $priceUnit,
        public TradeStock $stock,
        public ?bool $isActive = null,
    ) {}

    /** @param  array<string, mixed>  $row  values TraderProductRules accepted */
    public static function fromForm(array $row): self
    {
        $size = trim((string) ($row['size_variety'] ?? ''));
        $asks = (bool) ($row['ask_price'] ?? false);

        return new self(
            name: trim((string) $row['name']),
            sizeVariety: $size === '' ? null : $size,
            grade: ProduceGrade::from((string) $row['grade']),
            priceFromPaise: $asks ? null : TraderProductRules::paise($row['price_from'] ?? null),
            priceToPaise: $asks ? null : TraderProductRules::paise($row['price_to'] ?? null),
            priceUnit: $asks ? null : TradeUnit::from((string) $row['price_unit']),
            stock: TradeStock::from((string) $row['stock']),
            isActive: isset($row['is_active']) ? (bool) $row['is_active'] : null,
        );
    }
}
