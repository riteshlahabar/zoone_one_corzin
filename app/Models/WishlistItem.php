<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\StoresRupees;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One item a customer saved for later.
 *
 * Nothing is fillable: both columns are foreign keys, and both are set from
 * trusted state by app/Actions/Engagement — the customer from the session and
 * the item from ItemRepository::findPubliclyListed(). No posted field can file
 * a save under another account.
 */
class WishlistItem extends Model
{
    use StoresRupees;

    /** Paise attributes and the rupee columns or query aliases they are read from. */
    protected const RUPEE_COLUMNS = [
        'item_price_paise' => 'item_price_rupees',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    #[Scope]
    protected function forCustomer(Builder $query, int $customerId): void
    {
        $query->where('wishlist_items.customer_id', $customerId);
    }
}
