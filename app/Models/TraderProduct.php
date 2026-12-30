<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ProduceGrade;
use App\Enums\TradeStock;
use App\Enums\TradeUnit;
use App\Models\Concerns\StoresRupees;
use App\Trader\TradePrice;
use App\Trader\TraderOwner;
use App\Trader\TraderPhoto;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One product a trader supplies, of one store or one nearby place. Never sold
 * online: it is not an Item. No price means "Ask for price". Written only by
 * app/Actions/Trader.
 */
#[Fillable([
    'seller_id', 'place_id', 'name', 'photo_path', 'size_variety', 'grade',
    'price_from_paise', 'price_to_paise', 'price_unit', 'stock', 'is_active',
])]
class TraderProduct extends Model
{
    use StoresRupees;

    /** Paise attributes and the DECIMAL rupee columns they are stored in. */
    protected const RUPEE_COLUMNS = [
        'price_from_paise' => 'price_from',
        'price_to_paise' => 'price_to',
    ];

    /** @var array<string, mixed> */
    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return [
            'grade' => ProduceGrade::class,
            'price_unit' => TradeUnit::class,
            'stock' => TradeStock::class,
            'is_active' => 'boolean',
        ];
    }

    public function enquiries(): HasMany
    {
        return $this->hasMany(Enquiry::class);
    }

    public function asksForPrice(): bool
    {
        return $this->price_from_paise === null;
    }

    /** `price_label`: "₹1,200–1,600 / quintal" or "Ask for price". */
    protected function priceLabel(): Attribute
    {
        return Attribute::get(fn (): string => TradePrice::label($this->price_from_paise, $this->price_to_paise, $this->price_unit));
    }

    /** For a list or card; null when there is no photo. */
    public function smallPhotoUrl(): ?string
    {
        return TraderPhoto::smallUrl($this->photo_path, TraderOwner::of($this));
    }

    public function photoUrl(): ?string
    {
        return TraderPhoto::url($this->photo_path, TraderOwner::of($this));
    }

    /** "Medium size · Standard grade" */
    public function gradeLine(): string
    {
        return implode(' · ', array_filter([$this->size_variety, $this->grade->label().' grade'], filled(...)));
    }
}
