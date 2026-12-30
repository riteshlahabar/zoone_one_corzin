<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One store a customer marked as a favourite, or one petrol pump or trader the
 * admin added as a nearby place.
 *
 * Nothing is fillable, for the same reason as WishlistItem: the customer comes
 * from the session, the store from SellerRepository::findPubliclyListed() and
 * the place from PlaceRepository::findListed().
 */
class FavouriteStore extends Model
{
    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    public function place(): BelongsTo
    {
        return $this->belongsTo(Place::class);
    }

    /** The store or the place, whichever this row names. */
    protected function target(): Attribute
    {
        return Attribute::get(fn (): Seller|Place|null => $this->seller_id === null ? $this->place : $this->seller);
    }

    #[Scope]
    protected function forCustomer(Builder $query, int $customerId): void
    {
        $query->where('favourite_stores.customer_id', $customerId);
    }
}
