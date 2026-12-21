<?php

declare(strict_types=1);

namespace Modules\Customer\Engagement\Livewire\Concerns;

use App\Actions\Engagement\SubmitBookingReviewAction;
use App\Actions\Engagement\SubmitReviewAction;
use App\Actions\Engagement\UpdateReviewAction;
use App\Enums\ReviewStatus;
use App\Exceptions\ReviewBlockedException;
use App\Repositories\Contracts\BookingRepositoryContract;
use App\Repositories\Contracts\ReviewRepositoryContract;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;

/**
 * The write / edit review modal on Reviews & Ratings.
 *
 * The ids a submit acts on are #[Locked], so the browser cannot rewrite them
 * between opening the modal and saving it — and even so, the submit actions
 * re-resolve the order or booking through the customer-scoped lookup, and an edit
 * re-loads the review through ReviewRepository::findForCustomer().
 */
trait WritesAReview
{
    use FocusesFirstInvalidField;

    public bool $modalOpen = false;

    #[Locked]
    public ?int $reviewOrderId = null;

    #[Locked]
    public ?int $reviewItemId = null;

    #[Locked]
    public ?int $reviewBookingId = null;

    /** My Bookings links here with ?booking=<id>; emptied once the form opened. */
    #[Url(as: 'booking', except: '')]
    public string $linkedBooking = '';

    #[Locked]
    public ?int $editingReviewId = null;

    /** A shop review, or one given as stars only, may stay without words. */
    #[Locked]
    public bool $bodyOptional = false;

    public string $reviewSubject = '';

    public int $rating = 0;

    public string $body = '';

    public function startReview(int $orderId, int $itemId, string $subject): void
    {
        $this->resetReviewForm();
        $this->reviewOrderId = $orderId;
        $this->reviewItemId = $itemId;
        $this->reviewSubject = mb_substr($subject, 0, 150);
        $this->modalOpen = true;
    }

    public function startBookingReview(int $bookingId): void
    {
        $this->resetReviewForm();
        $booking = app(BookingRepositoryContract::class)->findForCustomer($bookingId, $this->customerId());

        if ($booking?->review !== null) {
            $this->editReview((int) $booking->review->id);

            return;
        }

        if ($booking === null || ! $booking->awaitsReview()) {
            $this->js("notify('That booking cannot be reviewed. Only completed bookings can be reviewed.')");

            return;
        }

        $this->reviewBookingId = (int) $booking->id;
        $this->reviewSubject = (string) $booking->service_name;
        $this->modalOpen = true;
    }

    /** The address is the visitor's to type, so only a plain id is looked up. */
    protected function openLinkedBooking(): void
    {
        $id = filter_var($this->linkedBooking, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $this->linkedBooking = '';

        if ($id !== false) {
            $this->startBookingReview($id);
        }
    }

    public function editReview(int $reviewId): void
    {
        $review = app(ReviewRepositoryContract::class)->findForCustomer($reviewId, $this->customerId());

        if ($review === null) {
            $this->js("notify('That review could not be found.')");

            return;
        }

        $this->resetReviewForm();
        $this->editingReviewId = (int) $review->id;
        $this->bodyOptional = $review->isOfShop() || blank($review->body);
        $this->reviewSubject = (string) ($review->item?->name ?? $review->seller?->store_name ?? 'Your review');
        $this->rating = (int) $review->rating;
        $this->body = (string) $review->body;
        $this->modalOpen = true;
    }

    public function closeReview(): void
    {
        $this->resetReviewForm();
    }

    public function saveReview(): void
    {
        $this->validateAndFocus($this->reviewRules(), $this->reviewMessages(), ['rating', 'body']);

        $editing = $this->editingReviewId !== null;

        try {
            $editing ? $this->updateExisting() : $this->submitNew();
        } catch (ReviewBlockedException $e) {
            $this->addError('rating', $e->getMessage());

            return;
        }

        $live = $this->rating >= ReviewStatus::AUTO_PUBLISH_FROM;
        $this->resetReviewForm();
        $this->js(match (true) {
            $live && $editing => "notify('Your review was updated.')",
            $live => "notify('Thanks — your review is published.')",
            default => "notify('Thanks — your review will appear after a quick check by our team.')",
        });
    }

    private function submitNew(): void
    {
        if ($this->reviewBookingId !== null) {
            app(SubmitBookingReviewAction::class)
                ->handle($this->customer(), $this->reviewBookingId, $this->rating, trim($this->body));

            return;
        }

        if ($this->reviewOrderId === null || $this->reviewItemId === null) {
            throw ReviewBlockedException::notReviewable();
        }

        app(SubmitReviewAction::class)->handle(
            $this->customer(),
            $this->reviewOrderId,
            $this->reviewItemId,
            $this->rating,
            trim($this->body),
        );
    }

    private function updateExisting(): void
    {
        $review = app(ReviewRepositoryContract::class)
            ->findForCustomer((int) $this->editingReviewId, $this->customerId());

        if ($review === null) {
            throw ReviewBlockedException::notReviewable();
        }

        app(UpdateReviewAction::class)->handle($review, $this->rating, trim($this->body));
    }

    /** @return array<string, mixed> */
    private function reviewRules(): array
    {
        return [
            'rating' => ['required', 'integer', 'between:1,5'],
            'body' => $this->bodyOptional
                ? ['nullable', 'string', 'max:2000']
                : ['required', 'string', 'min:10', 'max:2000'],
        ];
    }

    /** @return array<string, string> */
    private function reviewMessages(): array
    {
        return [
            'rating.required' => 'Choose a star rating from 1 to 5.',
            'rating.between' => 'Choose a star rating from 1 to 5.',
            'body.required' => 'Tell other customers a little about your experience.',
            'body.min' => 'Your review needs at least 10 characters.',
            'body.max' => 'Your review cannot exceed 2,000 characters.',
        ];
    }

    private function resetReviewForm(): void
    {
        $this->modalOpen = false;
        $this->reviewOrderId = null;
        $this->reviewItemId = null;
        $this->reviewBookingId = null;
        $this->editingReviewId = null;
        $this->bodyOptional = false;
        $this->reviewSubject = '';
        $this->rating = 0;
        $this->body = '';
        $this->resetValidation();
    }
}
