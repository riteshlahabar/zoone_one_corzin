<?php

declare(strict_types=1);

namespace App\Models;

use App\Booking\StoredTime;
use App\Enums\BookingActor;
use App\Enums\TableBookingStatus;
use App\Models\Concerns\HasReviews;
use App\Support\BusinessName;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A table held for a party. The status and what goes with it are written by
 * app/Actions/TableBooking only, so none of them is fillable.
 */
#[Fillable([
    'reference', 'customer_id', 'seller_id', 'dining_table_id', 'table_name', 'guests',
    'starts_at', 'ends_at', 'contact_name', 'contact_phone', 'note',
])]
class TableBooking extends Model
{
    use HasReviews;

    protected function casts(): array
    {
        return [
            'status' => TableBookingStatus::class,
            'cancelled_by' => BookingActor::class,
            'guests' => 'integer',
            'with_food' => 'boolean',
            'total_paise' => 'integer',
            'commission_paise' => 'integer',
            'seller_payout_paise' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function diningTable(): BelongsTo
    {
        return $this->belongsTo(DiningTable::class, 'dining_table_id');
    }

    /** The dishes ordered with the table, when it was booked with food. */
    public function dishes(): HasMany
    {
        return $this->hasMany(TableBookingDish::class)->orderBy('id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** The restaurant's wallet credit for it (RecordTableBookingEarningAction). */
    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(SellerLedgerEntry::class);
    }

    /** What every screen shows. TableBookingRepository::filterByStatus() is the same rule in SQL. */
    protected function currentStatus(): Attribute
    {
        return Attribute::get(fn (): TableBookingStatus => $this->status === TableBookingStatus::Requested && $this->starts_at <= StoredTime::now()
            ? TableBookingStatus::Expired
            : $this->status);
    }

    /** "T4 · Outdoor"; the name it had when the table has been deleted since. */
    protected function tableLabel(): Attribute
    {
        return Attribute::get(fn (): string => $this->diningTable === null
            ? $this->table_name
            : $this->diningTable->name.' · '.$this->diningTable->area->label());
    }

    /** "Cancelled by the restaurant", or the status itself. */
    public function statusLabel(): string
    {
        return $this->current_status === TableBookingStatus::Cancelled && $this->cancelled_by !== null
            ? 'Cancelled by '.match ($this->cancelled_by) {
                BookingActor::Customer => 'the customer',
                BookingActor::Provider => 'the restaurant',
                BookingActor::Admin, BookingActor::System => BusinessName::current(),
            }
        : $this->current_status->label();
    }
}
