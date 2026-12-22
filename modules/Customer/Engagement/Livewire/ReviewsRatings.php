<?php

declare(strict_types=1);

namespace Modules\Customer\Engagement\Livewire;

use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\TableConfig;
use App\Repositories\Contracts\ReviewRepositoryContract;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Account → Reviews & Ratings (`zoone_one_customer_reviews_ratings.html`).
 *
 * Three tiles, the completed bookings (service and table) and delivered lines
 * still waiting for a review, and the customer's own submitted reviews — every
 * read from ReviewRepository with Auth::id(). Writing goes through
 * SubmitBookingReviewAction, SubmitReviewAction or (a table booking)
 * RatePurchaseAction and editing through UpdateReviewAction, all behind the
 * WritesAReview modal.
 *
 * Not built from the design: the Services / Products tabs.
 */
#[Layout('customer::layouts.app')]
#[Title('Reviews & Ratings')]
final class ReviewsRatings extends Component
{
    use Concerns\ListsSavedRows;
    use Concerns\OwnsTheAccount;
    use Concerns\WritesAReview;
    use WithPagination;

    /** "Reviewed" on an order links here with ?order=<id>: only that order's reviews are listed. */
    #[Url(as: 'order', except: '')]
    public string $ofOrder = '';

    /** Pending lines shown before "show more" pages them. */
    private const PENDING_PER_PAGE = 5;

    public function mount(): void
    {
        $this->perPage = 8;
        $this->openLinkedBooking();
    }

    public function render(): View
    {
        $reviews = app(ReviewRepositoryContract::class);
        $customerId = $this->customerId();
        $config = $this->listConfig();

        return view('customer::engagement.reviews', [
            'customer' => $this->customer(),
            'rows' => $this->pagedRows($config),
            'pending' => $reviews->pendingQuery($customerId)
                ->paginate(self::PENDING_PER_PAGE, ['*'], 'pending'),
            'pendingBookings' => $reviews->pendingBookingsQuery($customerId)
                ->paginate(self::PENDING_PER_PAGE, ['*'], 'pendingBookings'),
            'pendingTables' => $reviews->pendingTableBookingsQuery($customerId)
                ->paginate(self::PENDING_PER_PAGE, ['*'], 'pendingTables'),
            'given' => $reviews->ratingGivenByCustomer($customerId),
            'submittedCount' => $reviews->countForCustomer($customerId),
            'sorts' => $this->sortOptions($config, 'Newest first'),
        ]);
    }

    protected function baseQuery(): Builder
    {
        $order = filter_var($this->ofOrder, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return app(ReviewRepositoryContract::class)->historyQuery($this->customerId())
            ->when($order !== false, fn (Builder $q) => $q->where('order_id', $order));
    }

    protected function searchColumn(): string
    {
        return 'reviews.body';
    }

    protected function listConfig(): TableConfig
    {
        return TableConfig::make('My reviews')
            ->columns([
                Column::text('subject_label', 'Type'),
                Column::text('item.name', 'Item'),
                Column::text('seller.store_name', 'Store'),
                Column::text('order.order_number', 'Order'),
                Column::text('booking.reference', 'Booking'),
                Column::text('tableBooking.reference', 'Table booking'),
                Column::number('rating', 'Rating')->sortable('reviews.rating'),
                Column::text('body', 'Review'),
                Column::dateTime('created_at', 'Written')->sortable('reviews.created_at'),
            ])
            ->perPage($this->perPage)
            ->exportAs('my-reviews');
    }
}
