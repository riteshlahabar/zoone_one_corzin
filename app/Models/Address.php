<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One entry in a customer's address book.
 *
 * customer_id is absent from $fillable on purpose: it comes from the signed-in
 * account in app/Actions/Customer, never from a form field, so no request can
 * file an address under someone else's name.
 *
 * is_default is absent for the same reason — one row per customer may hold it,
 * which only SetDefaultAddressAction can keep true.
 */
#[Fillable([
    'label', 'contact_name', 'contact_phone',
    'address_line', 'city', 'pincode', 'lat', 'lng',
])]
class Address extends Model
{
    protected function casts(): array
    {
        return [
            'lat' => 'decimal:7',
            'lng' => 'decimal:7',
            'is_default' => 'boolean',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    /** Single line for a list cell or a confirmation screen. */
    public function summary(): string
    {
        return implode(', ', array_filter([
            $this->address_line,
            $this->city,
            $this->pincode,
        ]));
    }

    /**
     * Whether this address can be measured against a store's zone. Without a
     * pin, ServiceabilityChecker falls back to the pincode.
     */
    public function hasCoordinates(): bool
    {
        return $this->lat !== null && $this->lng !== null;
    }

    #[Scope]
    protected function forCustomer(Builder $query, int $customerId): void
    {
        $query->where('customer_id', $customerId);
    }

    /** The address book's order: the default first, then newest. */
    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderByDesc('is_default')->orderByDesc('id');
    }
}
