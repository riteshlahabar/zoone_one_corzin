<?php

declare(strict_types=1);

namespace Modules\Customer\Engagement\Livewire;

use App\Actions\Engagement\SubmitOpenReviewAction;
use App\Actions\Engagement\UpdateReviewAction;
use App\Exceptions\ReviewBlockedException;
use App\Repositories\Contracts\OpenReviewRepositoryContract;
use App\Repositories\Contracts\ReviewRepositoryContract;
use App\Support\Review\OpenReviewSubject;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;
use Modules\Customer\Shell\SignIn\ReturnAfterSignIn;

/**
 * The reviews of a petrol pump or a market yard trader — a store (seller-id) or
 * an entry the admin added (place-id) — with the button to write or change
 * one's own. Nested in their pages, which include
 * customer::engagement.open-reviews-styles and listen for `review-saved`.
 */
final class OpenReviews extends Component
{
    use Concerns\ChecksAReview;
    use Concerns\FocusesFirstInvalidField;
    use Concerns\OwnsTheAccount;
    use WithPagination;

    public const PER_PAGE = 5;

    #[Locked]
    public ?int $sellerId = null;

    #[Locked]
    public ?int $placeId = null;

    #[Locked]
    public string $heading = 'Customer reviews';

    /** The name shown in the form. */
    #[Locked]
    public string $reviewSubject = '';

    public bool $modalOpen = false;

    #[Locked]
    public ?int $editingReviewId = null;

    /** A review of a shop may be given as stars only. */
    #[Locked]
    public bool $bodyOptional = true;

    public int $rating = 0;

    public string $body = '';

    public function startReview(): void
    {
        if (! Auth::check()) {
            app(ReturnAfterSignIn::class)->rememberThisPage(route('customer.home'));
            $this->redirectRoute('customer.login', navigate: true);

            return;
        }

        $this->closeReview();
        $given = app(OpenReviewRepositoryContract::class)->givenBy($this->customerId(), $this->subject());
        $this->editingReviewId = $given?->id;
        $this->rating = (int) $given?->rating;
        $this->body = (string) $given?->body;
        $this->modalOpen = true;
    }

    public function closeReview(): void
    {
        $this->reset('modalOpen', 'editingReviewId', 'rating', 'body');
        $this->resetValidation();
    }

    public function saveReview(): void
    {
        $this->validateAndFocus($this->reviewRules(), $this->reviewMessages(), ['rating', 'body']);

        $editing = $this->editingReviewId !== null;

        try {
            $editing ? $this->updateExisting() : app(SubmitOpenReviewAction::class)
                ->handle($this->customer(), $this->subject(), $this->rating, trim($this->body));
        } catch (ReviewBlockedException $e) {
            $this->addError('rating', $e->getMessage());

            return;
        }

        $this->thankForReview($this->rating, $editing);
        $this->closeReview();
        $this->dispatch('review-saved');
    }

    public function render(): View
    {
        $reviews = app(OpenReviewRepositoryContract::class);

        return view('customer::engagement.open-reviews', [
            'shown' => $reviews->rating($this->subject()),
            'comments' => $reviews->comments($this->subject())->paginate(self::PER_PAGE, pageName: 'reviews'),
            'mine' => Auth::check() ? $reviews->givenBy($this->customerId(), $this->subject()) : null,
        ]);
    }

    private function updateExisting(): void
    {
        $review = app(ReviewRepositoryContract::class)
            ->findForCustomer((int) $this->editingReviewId, $this->customerId()) ?? throw ReviewBlockedException::notOpen();

        app(UpdateReviewAction::class)->handle($review, $this->rating, trim($this->body));
    }

    private function subject(): OpenReviewSubject
    {
        return $this->placeId === null
            ? OpenReviewSubject::store((int) $this->sellerId)
            : OpenReviewSubject::place($this->placeId);
    }
}
