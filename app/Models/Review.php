<?php

declare(strict_types=1);

namespace App\Models;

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
 */
#[Fillable(['rating', 'body'])]
class Review extends Model
{
    protected function casts(): array
    {
        return [
            'rating' => 'integer',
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

    /** The reviews screen's order, and the store profile's: newest first. */
    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderByDesc('id');
    }
}
