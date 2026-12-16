<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ReviewHideReason;
use App\Enums\ReviewStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One rating and write-up left by a customer against one store.
 *
 * customer_id and seller_id are absent from $fillable on purpose. The customer
 * comes from the signed-in account and the seller is read off the order being
 * reviewed — both in app/Actions/Engagement — so no posted field can file a
 * review under someone else's name or against someone else's store.
 *
 * order_id and item_id are absent for the same reason: SubmitReviewAction
 * resolves them through OrderRepository::findForCustomer(), which is what
 * stops a posted order id from reviewing an order the customer never placed.
 *
 * status, hide_reason and moderated_* are never fillable: SubmitReviewAction
 * sets the first status from the rating and only admin actions change it.
 */
#[Fillable(['rating', 'body'])]
class Review extends Model
{
    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'status' => ReviewStatus::class,
            'hide_reason' => ReviewHideReason::class,
            'moderated_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function moderatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'moderated_by');
    }

    /** What customers may see and what every public average counts. */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('reviews.status', ReviewStatus::Published->value);
    }

    #[Scope]
    protected function forCustomer(Builder $query, int $customerId): void
    {
        $query->where('customer_id', $customerId);
    }

    #[Scope]
    protected function forSeller(Builder $query, int $sellerId): void
    {
        $query->where('seller_id', $sellerId);
    }

    /** A product's reviews, including those its buyers left on one of its variations or portions. */
    #[Scope]
    protected function forProduct(Builder $query, int $itemId): void
    {
        $query->where(fn (Builder $q) => $q
            ->where('reviews.item_id', $itemId)
            ->orWhereIn('reviews.item_id', Item::query()->select('id')->where('parent_item_id', $itemId)));
    }

    /** The reviews screen's order, and the store profile's: newest first. */
    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderByDesc('id');
    }
}
