<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ReviewHideReason;
use App\Enums\ReviewStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * One rating and write-up left by a customer: of a product or a service, or —
 * with no item — of the shop itself. One of order_id / booking_id /
 * table_booking_id is set; a table booking rates only the shop. None is set on
 * a review of a petrol pump or a market yard trader, and place_id stands in for
 * seller_id when the admin added it (SubmitOpenReviewAction).
 *
 * customer_id and seller_id are absent from $fillable on purpose. The customer
 * comes from the signed-in account and the seller is read off the order being
 * reviewed — both in app/Actions/Engagement — so no posted field can file a
 * review under someone else's name or against someone else's store.
 *
 * order_id, booking_id, table_booking_id and item_id are absent for the same reason:
 * SubmitReviewAction and SubmitBookingReviewAction resolve them through
 * findForCustomer(), which is what stops a posted id from reviewing an order
 * or booking the customer never placed. store_review_key is ReviewWriter's.
 *
 * status, hide_reason and moderated_* are never fillable: ReviewWriter
 * sets the first status from the rating and only admin actions change it.
 */
#[Fillable(['rating', 'body'])]
class Review extends Model
{
    /** What a review can be about, for the list filters; see about(). */
    public const SUBJECTS = ['order' => 'Product orders', 'booking' => 'Service bookings', 'store' => 'Shops'];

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

    /** Set, with no seller, when the admin added what is reviewed. */
    public function place(): BelongsTo
    {
        return $this->belongsTo(Place::class);
    }

    /** The store, or the place the admin added. */
    public function shopName(): string
    {
        return (string) ($this->seller?->store_name ?? $this->place?->name);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function tableBooking(): BelongsTo
    {
        return $this->belongsTo(TableBooking::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function moderatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'moderated_by');
    }

    /** The shop itself, not something bought from it. */
    public function isOfShop(): bool
    {
        return $this->item_id === null;
    }

    /** `subject_label`, for the lists and their exports. */
    protected function subjectLabel(): Attribute
    {
        return Attribute::get(fn (): string => match (true) {
            $this->isOfShop() => 'Shop',
            $this->booking_id !== null => 'Service',
            default => 'Product',
        });
    }

    /** The first name is all other customers see of a reviewer. */
    public function reviewerName(): string
    {
        return Str::before(trim((string) $this->customer?->name), ' ') ?: 'Customer';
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

    /** A key of SUBJECTS: what the review is about. Anything else changes nothing. */
    #[Scope]
    protected function about(Builder $query, string $subject): void
    {
        match ($subject) {
            'order' => $query->whereNull('reviews.booking_id')->whereNotNull('reviews.item_id'),
            'booking' => $query->whereNotNull('reviews.booking_id')->whereNotNull('reviews.item_id'),
            'store' => $query->whereNull('reviews.item_id'),
            default => null,
        };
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
