<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ItemStatus;
use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A catalog row belonging to one store. Status and the admin stock block are
 * absent from $fillable on purpose: both are moderation decisions and go
 * through app/Actions/Catalog, never through a mass assignment.
 */
#[Fillable([
    'seller_id', 'category_id', 'name', 'slug', 'sku',
    'unit_label', 'description', 'image_path', 'price_paise', 'is_in_stock',
    // Services (lane C): a package is a child row of its service.
    'parent_item_id', 'compare_at_price_paise', 'duration_min_minutes',
    'duration_max_minutes', 'serves_at_customer', 'serves_at_provider', 'visit_fee_paise',
])]
class Item extends Model
{
    /**
     * A new item is a Draft before it reaches the database. The column default
     * alone is not read back onto a created model, which would leave status
     * null until the row is refreshed.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'draft',
    ];

    protected function casts(): array
    {
        return [
            'status' => ItemStatus::class,
            'price_paise' => 'integer',
            'is_in_stock' => 'boolean',
            'is_stock_blocked' => 'boolean',
            'status_changed_at' => 'datetime',
            'compare_at_price_paise' => 'integer',
            'duration_min_minutes' => 'integer',
            'duration_max_minutes' => 'integer',
            'serves_at_customer' => 'boolean',
            'serves_at_provider' => 'boolean',
            'visit_fee_paise' => 'integer',
        ];
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** The service a package belongs to; null on a service or a product. */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_item_id');
    }

    /** A service's package tiers, cheapest first. */
    public function packages(): HasMany
    {
        return $this->hasMany(self::class, 'parent_item_id')->orderBy('price_paise')->orderBy('id');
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

    public function price(): Money
    {
        return Money::fromPaise((int) $this->price_paise);
    }

    /**
     * Published, the seller has it, and admin has not pulled it. All three must
     * hold — being published is not the same as being available.
     */
    public function isSellable(): bool
    {
        return $this->status->canSell()
            && $this->is_in_stock
            && ! $this->is_stock_blocked;
    }

    /** Why a customer cannot buy this right now, or null when they can. */
    public function unavailableReason(): ?string
    {
        return match (true) {
            $this->is_stock_blocked => 'Withdrawn by admin',
            ! $this->status->canSell() => $this->status->label(),
            ! $this->is_in_stock => 'Out of stock',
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

    /** The one definition of "a customer may buy this right now". */
    #[Scope]
    protected function sellable(Builder $query): void
    {
        $query->where('status', ItemStatus::Published->value)
            ->where('is_in_stock', true)
            ->where('is_stock_blocked', false)
            ->standalone();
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
