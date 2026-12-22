<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AttributeInputType;
use App\Enums\BusinessType;
use App\Enums\FoodType;
use App\Enums\ItemKind;
use App\Enums\ItemStatus;
use App\Enums\ProductType;
use App\Enums\ServicePriceType;
use App\Models\Concerns\HasApproval;
use App\Models\Concerns\HasItemExtras;
use App\Models\Concerns\HasSellingUnit;
use App\Models\Concerns\HasVariantOptions;
use App\Models\Concerns\PausedByShop;
use App\Models\Concerns\StoresRupees;
use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * A catalog row belonging to one store. Status and the admin stock block are
 * absent from $fillable on purpose: both are moderation decisions and go
 * through app/Actions/Catalog, never through a mass assignment.
 */
#[Fillable([
    'seller_id', 'category_id', 'kind', 'product_type', 'price_type', 'name', 'slug', 'sku',
    'unit_label', 'unit_quantity', 'selling_unit_id', 'description', 'short_description', 'specifications', 'return_policy',
    'image_path', 'price_paise', 'is_in_stock', 'stock_qty', 'gst_rate_id',
    // Services (lane C): a package is a child row of its service.
    'parent_item_id', 'compare_at_price_paise', 'duration_min_minutes',
    'duration_max_minutes', 'serves_at_customer', 'serves_at_provider', 'serves_online', 'visit_fee_paise',
    // Item extra fields (10-12).
    'hsn_code', 'purchase_price_paise', 'max_per_order', 'food_type', 'prep_minutes',
])]
class Item extends Model
{
    use StoresRupees;

    /** Paise attributes and the DECIMAL rupee columns they are stored in. */
    protected const RUPEE_COLUMNS = [
        'revenue_paise' => 'revenue_rupees',
        'commission_paise' => 'commission_rupees',
        'price_paise' => 'selling_price',
        'compare_at_price_paise' => 'original_price',
        'purchase_price_paise' => 'purchase_price',
        'visit_fee_paise' => 'visit_fee',
    ];

    use HasApproval, HasItemExtras, HasSellingUnit, HasVariantOptions, PausedByShop;

    /**
     * The cost price is the seller's business alone: never in a toArray() or
     * a JSON response that could reach a customer.
     *
     * @var list<string>
     */
    protected $hidden = ['purchase_price'];

    /**
     * A new item is a Draft before it reaches the database. The column default
     * alone is not read back onto a created model, which would leave status
     * null until the row is refreshed.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'draft',
        'kind' => 'product',
        'product_type' => 'simple',
        'price_type' => 'starting_from',
        'food_type' => 'na',
    ];

    protected function casts(): array
    {
        return [
            'status' => ItemStatus::class,
            'kind' => ItemKind::class,
            'product_type' => ProductType::class,
            'price_type' => ServicePriceType::class,
            'serves_online' => 'boolean',
            'selling_price' => 'decimal:2',
            'is_in_stock' => 'boolean',
            'is_stock_blocked' => 'boolean',
            'is_paused' => 'boolean',
            'stock_qty' => 'integer',
            'specifications' => 'array',
            'status_changed_at' => 'datetime',
            'approval_requested_at' => 'datetime',
            'original_price' => 'decimal:2',
            'duration_min_minutes' => 'integer',
            'duration_max_minutes' => 'integer',
            'serves_at_customer' => 'boolean',
            'serves_at_provider' => 'boolean',
            'visit_fee' => 'decimal:2',
            'purchase_price' => 'decimal:2',
            'max_per_order' => 'integer',
            'food_type' => FoodType::class,
            'prep_minutes' => 'integer',
        ];
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    /**
     * Filed under a subcategory of its store's marketplace category. An item
     * still on a top-level category (from before 13-12-2026) cannot be
     * published until its seller picks one.
     */
    public function isFiledUnderSubcategory(): bool
    {
        // Read from the loaded relations only when they carry the column; a
        // list may have loaded them with a narrower select.
        $category = $this->relationLoaded('category') && $this->category !== null
            && array_key_exists('parent_id', $this->category->getAttributes())
                ? $this->category
                : Category::query()->select(['id', 'parent_id'])->find($this->category_id);

        if ($category?->parent_id === null) {
            return false;
        }

        $storeCategoryId = $this->relationLoaded('seller') && $this->seller !== null
            && array_key_exists('category_id', $this->seller->getAttributes())
                ? $this->seller->category_id
                : Seller::query()->whereKey($this->seller_id)->value('category_id');

        if ((int) $category->parent_id === (int) $storeCategoryId) {
            return true;
        }

        // Point 98: or one of the store's further marketplace categories.
        return DB::table('seller_categories')
            ->where('seller_id', $this->seller_id)->where('category_id', $category->parent_id)->exists();
    }

    /** Values of the subcategory's dynamic attributes (and a variation's combination). */
    public function attributeValues(): HasMany
    {
        return $this->hasMany(ItemAttributeValue::class);
    }

    /**
     * Its dynamic attribute values as "Label: Value" rows, in the admin's
     * attribute order (points 23, 24): options joined, Yes/No spelled out.
     * Attributes without a value are left out, so no empty row is shown.
     *
     * @return list<array{label: string, value: string}>
     */
    public function specificationRows(): array
    {
        return $this->attributeValues()->with(['attribute', 'option'])->get()
            ->filter(fn (ItemAttributeValue $row): bool => $row->attribute !== null)
            ->groupBy('attribute_id')
            ->sortBy(fn ($rows) => [$rows->first()->attribute->sort_order, $rows->first()->attribute->name])
            ->map(function ($rows): array {
                $attribute = $rows->first()->attribute;
                $value = match ($attribute->input_type) {
                    AttributeInputType::Dropdown, AttributeInputType::MultiSelect => $rows->map(fn ($r) => $r->option?->value)->filter()->implode(', '),
                    AttributeInputType::YesNo => $rows->first()->value === 'yes' ? 'Yes' : 'No',
                    default => trim((string) $rows->first()->value),
                };

                return ['label' => (string) $attribute->name, 'value' => $value];
            })
            ->filter(fn (array $row): bool => $row['value'] !== '')
            ->values()->all();
    }

    /** A service priced only by quotation: the provider sends the price per booking. */
    public function isQuotationOnly(): bool
    {
        return $this->kind === ItemKind::Service && $this->price_type === ServicePriceType::Quotation;
    }

    /** A Variable product sells only through its variations (points 17, 19). */
    public function isVariable(): bool
    {
        return $this->kind === ItemKind::Product && $this->product_type === ProductType::Variable;
    }

    /** Original price (MRP), when the seller gave one. */
    public function originalPrice(): ?Money
    {
        return $this->compare_at_price_paise === null ? null : Money::fromPaise((int) $this->compare_at_price_paise);
    }

    /** Discount from the original price, calculated, never stored (point 18). */
    public function discountPercent(): ?int
    {
        $original = (int) $this->compare_at_price_paise;
        $price = (int) $this->price_paise;

        return $original > 0 && $price < $original ? (int) floor(($original - $price) * 100 / $original) : null;
    }

    /** Product, Food or Service: inherited from its subcategory's marketplace category (decision #49). */
    public function businessType(): ?BusinessType
    {
        $category = $this->relationLoaded('category') ? $this->category : null;

        // A narrow eager load (id, name) cannot answer: read the row itself.
        if ($category === null || ! array_key_exists('parent_id', $category->getAttributes())) {
            $category = Category::query()->with('parent')->find($this->category_id);
        }

        return $category?->businessType();
    }

    /** The admin subcategory this item is filed under (its parent is the store's category). */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * The row this one hangs under: a service for a package tier, or a
     * product for a variant (another size or pack). Null on a top-level row.
     */
    public function gstRate(): BelongsTo
    {
        return $this->belongsTo(GstRate::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_item_id');
    }

    /** A service's package tiers, cheapest first. */
    public function packages(): HasMany
    {
        return $this->hasMany(self::class, 'parent_item_id')->orderBy('selling_price')->orderBy('id');
    }

    /**
     * A product's other options (500 g, 2 kg …), cheapest first. The product
     * row itself is the first option; these are the rest. Same column as
     * packages — which one a child is depends on the store's vertical.
     */
    public function variants(): HasMany
    {
        return $this->hasMany(self::class, 'parent_item_id')->orderBy('selling_price')->orderBy('id');
    }

    /** Order lines that sold this item — read by the product report. */
    public function orderLines(): HasMany
    {
        return $this->hasMany(OrderLine::class);
    }

    /** The gallery beyond the cover image. */
    public function images(): HasMany
    {
        return $this->hasMany(ItemImage::class)->orderBy('position')->orderBy('id');
    }

    public function statusChangedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'status_changed_by');
    }

    /** Where a customer opens this listing: the service page for a service, else the item page. */
    public function publicUrl(): string
    {
        return $this->kind === ItemKind::Service
            ? route('customer.services.show', ['id' => (int) $this->id])
            : route('customer.item', ['id' => (int) $this->id]);
    }

    public function price(): Money
    {
        return Money::fromPaise((int) $this->price_paise);
    }

    /**
     * Published, the seller has it, admin has not pulled it and the shop has
     * not paused it. All must hold: published is not the same as available.
     */
    public function isSellable(): bool
    {
        return $this->status->canSell()
            && $this->is_in_stock
            && ! $this->isSoldOut()
            && ! $this->is_stock_blocked
            && ! $this->is_paused
            && $this->parentAllowsSale();
    }

    /**
     * A variant sells only while its product does: a ZooneOne takedown or
     * withdrawal of the product covers every size of it.
     */
    private function parentAllowsSale(): bool
    {
        $parent = $this->parent_item_id === null ? null : $this->parent;

        return $parent === null
            || ($parent->status->canSell() && ! $parent->is_stock_blocked && ! $parent->is_paused);
    }

    /** A counted item with none left. A null count is not counted, never sold out. */
    public function isSoldOut(): bool
    {
        return $this->stock_qty !== null && $this->stock_qty < 1;
    }

    /** Whether this many can be taken from the count. Uncounted items always can. */
    public function hasStockFor(int $quantity): bool
    {
        return $this->stock_qty === null || $this->stock_qty >= $quantity;
    }

    /** Why a customer cannot buy this right now, or null when they can. */
    public function unavailableReason(): ?string
    {
        return match (true) {
            $this->is_stock_blocked => 'Withdrawn by admin',
            ! $this->status->canSell() => $this->status->label(),
            $this->isPaused() => self::PAUSED_REASON,
            ! $this->is_in_stock, $this->isSoldOut() => 'Out of stock',
            default => null,
        };
    }

    /**
     * A row a store sells in its own right, not a service package tier. A
     * package is bought only through its service's page, so it must never
     * appear in a catalog list or an item count — public, seller or admin
     * alike. The rule lives here so no query restates it.
     */
    #[Scope]
    protected function standalone(Builder $query): void
    {
        $query->whereNull('parent_item_id');
    }

    /**
     * The one definition of "a customer may buy this right now": a published,
     * un-withdrawn top-level row with at least one option in stock — itself,
     * or one of its variants (or a service's package tiers).
     */
    #[Scope]
    protected function sellable(Builder $query): void
    {
        $query->listed()
            ->where(function (Builder $q): void {
                $q->where(fn (Builder $own) => $this->hasStockLeft($own))
                    ->orWhereHas('variants', fn (Builder $variant) => $this->hasStockLeft(
                        $variant->where('status', ItemStatus::Published->value)->where('is_stock_blocked', false),
                    ));
            });
    }

    private function hasStockLeft(Builder $query): Builder
    {
        return $query->where('is_in_stock', true)
            ->where(fn (Builder $q) => $q->whereNull('stock_qty')->orWhere('stock_qty', '>', 0));
    }

    #[Scope]
    protected function status(Builder $query, ItemStatus $status): void
    {
        $query->where('status', $status->value);
    }

    #[Scope]
    protected function forSeller(Builder $query, int $sellerId): void
    {
        $query->where('seller_id', $sellerId);
    }
}
