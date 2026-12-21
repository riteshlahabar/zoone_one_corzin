<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Models\Concerns\StoresRupees;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'phone', 'password', 'role', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    use StoresRupees;

    /** Paise attributes and the rupee columns or query aliases they are read from. */
    protected const RUPEE_COLUMNS = [
        'spend_paise' => 'spend_rupees',
        'delivered_total_paise' => 'delivered_total_rupees',
    ];

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
        ];
    }

    /** The store this account owns, if it is a seller account. */
    public function seller(): HasOne
    {
        return $this->hasOne(Seller::class);
    }

    /** This customer's address book. */
    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class, 'customer_id');
    }

    /**
     * Orders this account placed as a customer. Used to ask a question *about*
     * the account — how many, how much — in the admin customer list. A screen
     * listing the orders themselves goes through OrderRepository, where the
     * scoping rule for each surface is written down.
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'customer_id');
    }

    /**
     * The stores this customer has ordered from, once each. A customer is not
     * owned by a store — ordering is the only link between the two, and it is
     * what the admin customer list shows as the customer's sellers.
     */
    public function orderedStores(): BelongsToMany
    {
        return $this->belongsToMany(Seller::class, 'orders', 'customer_id', 'seller_id')->distinct();
    }

    /** "City Pharmacy, Fresh Mart" — the eager-loaded stores as one cell. */
    protected function orderedStoreNames(): Attribute
    {
        return Attribute::get(fn (): string => $this->orderedStores
            ->pluck('store_name')
            ->unique()
            ->sort()
            ->implode(', '));
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isSeller(): bool
    {
        return $this->role === UserRole::Seller;
    }

    public function isSellerStaff(): bool
    {
        return $this->role === UserRole::SellerStaff;
    }

    /** May this account sign in to a panel at all. */
    public function canSignIn(): bool
    {
        return (bool) $this->is_active;
    }

    #[Scope]
    protected function role(Builder $query, UserRole $role): void
    {
        $query->where('role', $role->value);
    }

    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
