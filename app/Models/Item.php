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

/**
 * A catalog row belonging to one store. Status and the admin stock block are
 * absent from $fillable on purpose: both are moderation decisions and go
 * through app/Actions/Catalog, never through a mass assignment.
 */
#[Fillable([
    'seller_id', 'category_id', 'name', 'slug', 'sku',
    'unit_label', 'description', 'image_path', 'price_paise', 'is_in_stock',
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

    #[Scope]
    protected function sellable(Builder $query): void
    {
        $query->where('status', ItemStatus::Published->value)
            ->where('is_in_stock', true)
            ->where('is_stock_blocked', false);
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
