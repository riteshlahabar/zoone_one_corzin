<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\SupplierType;
use App\Enums\TradeBuyer;
use App\Enums\TradeUnit;
use App\Trader\TradeQuantity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\AsEnumCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * What a trader says about the business, of one store or one nearby place.
 * Written only by SaveTraderDetailsAction. `photos` are stored paths, cover first.
 */
#[Fillable([
    'seller_id', 'place_id', 'supplier_type', 'market_name', 'years_in_business', 'min_order_quantity', 'min_order_unit',
    'whatsapp', 'supplies_to', 'price_validity', 'payment_terms', 'pickup_delivery', 'packaging', 'quality', 'photos',
])]
class TraderDetail extends Model
{
    protected function casts(): array
    {
        return [
            'supplier_type' => SupplierType::class,
            'years_in_business' => 'integer',
            'min_order_quantity' => 'integer',
            'min_order_unit' => TradeUnit::class,
            'supplies_to' => AsEnumCollection::of(TradeBuyer::class),
            'photos' => 'array',
        ];
    }

    /** The subcategories the trader deals in. */
    public function dealsIn(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'trader_deals_in')->orderBy('categories.name');
    }

    /** "500 kg", or null when no minimum was given. */
    public function minimumOrder(): ?string
    {
        return TradeQuantity::label($this->min_order_quantity, $this->min_order_unit);
    }

    /** "8 years", or null. */
    public function yearsLabel(): ?string
    {
        return $this->years_in_business === null ? null
            : $this->years_in_business.' '.($this->years_in_business === 1 ? 'year' : 'years');
    }
}
