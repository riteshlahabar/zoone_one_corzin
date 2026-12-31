<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\BookingActor;
use App\Enums\LodgingBookingStatus;
use App\Lodging\Stay;
use App\Support\BusinessName;
use App\Support\IstDate;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One stay at a lodge, in one or more rooms of one type. The status, the
 * money and the terms are written by app/Actions/Lodging only, so none of them
 * is fillable. The days are written as Y-m-d; the night of check_out is not
 * part of the stay.
 */
#[Fillable([
    'reference', 'customer_id', 'seller_id', 'lodging_room_type_id', 'room_type_name',
    'check_in', 'check_out', 'guests', 'contact_name', 'contact_phone',
])]
class LodgingBooking extends Model
{
    protected function casts(): array
    {
        return [
            'status' => LodgingBookingStatus::class,
            'cancelled_by' => BookingActor::class,
            'check_in' => 'immutable_date:Y-m-d',
            'check_out' => 'immutable_date:Y-m-d',
            'cancel_window_hours' => 'integer',
            'guests' => 'integer',
            'price_per_night_paise' => 'integer',
            'discount_paise' => 'integer',
            'total_paise' => 'integer',
            'commission_paise' => 'integer',
            'seller_payout_paise' => 'integer',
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

    /** For its photos. The name and price of the booking are its own columns. */
    public function roomType(): BelongsTo
    {
        return $this->belongsTo(LodgingRoomType::class, 'lodging_room_type_id');
    }

    /** The rooms it holds, always as many as were booked. */
    public function rooms(): HasMany
    {
        return $this->hasMany(LodgingBookingRoom::class)->orderBy('id');
    }

    /**
     * The photos of one room it holds, cover first. Needs `roomType` and `rooms.room` loaded.
     *
     * @return list<string>
     */
    public function photosOf(LodgingBookingRoom $room): array
    {
        return $this->roomType->photosFor($room->room);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(SellerLedgerEntry::class);
    }

    /** The check-in date at the check-in time the lodge had when it was booked. */
    protected function arrivesAt(): Attribute
    {
        return Attribute::get(fn (): CarbonImmutable => $this->check_in->setTimeFromTimeString((string) $this->check_in_time));
    }

    /** The check-out date at the check-out time the lodge had when it was booked. */
    protected function leavesAt(): Attribute
    {
        return Attribute::get(fn (): CarbonImmutable => $this->check_out->setTimeFromTimeString((string) $this->check_out_time));
    }

    protected function nights(): Attribute
    {
        return Attribute::get(fn (): int => (int) $this->check_in->diffInDays($this->check_out));
    }

    /** "Room 101, Room 102". Needs `rooms.room` loaded. */
    protected function roomTitles(): Attribute
    {
        return Attribute::get(fn (): string => $this->rooms->map(fn (LodgingBookingRoom $room): string => $room->title())->implode(', '));
    }

    /**
     * What every screen shows. LodgingBookingRepository::filterByStatus() is the
     * same rule in SQL. Never cached: a booking just moved must not show its old one.
     */
    protected function currentStatus(): Attribute
    {
        return Attribute::get(fn (): LodgingBookingStatus => $this->status === LodgingBookingStatus::Requested && $this->check_in < IstDate::today()
            ? LodgingBookingStatus::Expired
            : $this->status)->withoutObjectCaching();
    }

    /** "Cancelled by the customer", or the status itself. */
    public function statusLabel(): string
    {
        return $this->current_status === LodgingBookingStatus::Cancelled && $this->cancelled_by !== null
            ? 'Cancelled by '.($this->cancelled_by === BookingActor::Customer ? 'the customer' : BusinessName::current())
            : $this->current_status->label();
    }

    /** Holds its rooms: waiting for payment, confirmed, or a request that can still be answered. The rest have let them go. */
    #[Scope]
    protected function holding(Builder $query): void
    {
        $query->where(fn (Builder $any) => $any
            ->whereIn('status', [LodgingBookingStatus::PendingPayment->value, LodgingBookingStatus::Confirmed->value])
            ->orWhere(fn (Builder $waiting) => $waiting
                ->where('status', LodgingBookingStatus::Requested->value)->beforeCheckIn()));
    }

    /** Has a night in common with the stay. One that leaves on the day the other comes has none. */
    #[Scope]
    protected function overlapping(Builder $query, Stay $stay): void
    {
        $query->where('check_in', '<', $stay->lastDay())->where('check_out', '>', $stay->firstDay());
    }

    /** Its check-in date is not over yet: guests may come until the end of it, so a request can still be answered. */
    #[Scope]
    protected function beforeCheckIn(Builder $query): void
    {
        $query->where('check_in', '>=', IstDate::today()->format('Y-m-d'));
    }

    /** Its check-out date and time is still to come: a current or coming stay. */
    #[Scope]
    protected function beforeCheckOut(Builder $query): void
    {
        $now = IstDate::now();

        $query->where(fn (Builder $any) => $any
            ->where('check_out', '>', $now->format('Y-m-d'))
            ->orWhere(fn (Builder $today) => $today->where('check_out', $now->format('Y-m-d'))->where('check_out_time', '>', $now->format('H:i:s'))));
    }
}
