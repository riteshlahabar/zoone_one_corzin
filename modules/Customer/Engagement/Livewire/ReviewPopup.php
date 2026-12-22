<?php

declare(strict_types=1);

namespace Modules\Customer\Engagement\Livewire;

use App\Actions\Engagement\ClaimReviewPromptAction;
use App\Actions\Engagement\CloseReviewPromptAction;
use App\Actions\Engagement\RatePurchaseAction;
use App\Enums\BusinessType;
use App\Enums\ReviewSource;
use App\Enums\ReviewStatus;
use App\Exceptions\ReviewBlockedException;
use App\Models\Review;
use App\Repositories\Contracts\ReviewPromptRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;
use App\Support\Review\ReviewChecklist;
use App\Support\Review\ReviewChecklistFinder;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Modules\Customer\Engagement\Support\ReviewPromptGate;

/**
 * "How was your order?" — one form for the shop and each product (or the
 * service). It opens by itself once a day for the newest order still owed a
 * review, and from every "Rate & Review" button.
 *
 * Mounted by the layout (engagement.review-popup-mount). Mounting only asks
 * whether a popup is due; the browser opens it after the page is shown. The
 * order or booking is re-resolved through the signed-in customer every time.
 */
final class ReviewPopup extends Component
{
    use Concerns\FocusesFirstInvalidField;

    /** A prompt closed on the way (refunded, already reviewed) lets the next one through. */
    private const TRIES = 3;

    #[Locked]
    public bool $due = false;

    #[Locked]
    public bool $open = false;

    #[Locked]
    public string $source = '';

    #[Locked]
    public int $subjectId = 0;

    /** @var array<string, mixed> stars by ReviewPart key */
    public array $ratings = [];

    /** @var array<string, mixed> words by ReviewPart key */
    public array $comments = [];

    public function mount(ReviewPromptGate $gate): void
    {
        $this->due = $gate->isDue();
    }

    public function showDue(ReviewPromptGate $gate, ReviewPromptRepositoryContract $prompts, ClaimReviewPromptAction $claim, CloseReviewPromptAction $close): void
    {
        $this->due = false;
        $customer = $gate->customer();

        for ($try = 0; $customer !== null && ! $this->open && $try < self::TRIES; $try++) {
            $prompt = $prompts->dueFor((int) $customer->id);

            if ($prompt === null) {
                return;
            }

            if (! $this->openFor($prompt->source(), $prompt->subjectId())) {
                $close->handle($prompt->source(), $prompt->subjectId());

                continue;
            }

            // Another tab showed it a moment ago: leave it to that one.
            $this->open = $claim->handle($prompt);
            $gate->quietToday($customer);

            return;
        }
    }

    #[On('rate-purchase')]
    public function start(string $source, int $id): void
    {
        $source = ReviewSource::tryFrom($source);

        if ($source === null || ! $this->openFor($source, $id)) {
            $this->js("notify('There is nothing left to review there.')");
        }
    }

    public function later(): void
    {
        $this->reset('due', 'open', 'source', 'subjectId', 'ratings', 'comments');
        $this->resetValidation();
    }

    public function submit(RatePurchaseAction $action, ReviewPromptGate $gate): void
    {
        $customer = $gate->customer();
        $keys = array_keys($this->checklist()?->remaining() ?? []);

        abort_if($customer === null, 403);

        if ($keys === []) {
            $this->addError('form', ReviewBlockedException::everythingReviewed()->getMessage());

            return;
        }

        $answers = $this->answers($keys);

        if ($answers === []) {
            $this->addError('ratings.'.$keys[0], 'Choose the stars for at least one of these.');
            $this->focusFirstInvalid(['ratings.'.$keys[0]]);

            return;
        }

        try {
            $reviews = $action->handle($customer, ReviewSource::from($this->source), $this->subjectId, $answers);
        } catch (ReviewBlockedException $e) {
            $this->addError('form', $e->getMessage());

            return;
        }

        $this->later();
        $this->dispatch('purchase-reviewed');
        $this->js($this->thanks($reviews));
    }

    public function render(): View
    {
        $checklist = $this->open ? $this->checklist() : null;

        return view('customer::engagement.review-popup', [
            'checklist' => $checklist,
            'itemNoun' => $checklist === null ? '' : $this->itemNoun($checklist),
        ]);
    }

    /** The store's own word for what was bought: Product or Dish, or the booked Service. */
    private function itemNoun(ReviewChecklist $checklist): string
    {
        return $checklist->source === ReviewSource::Order
            ? BusinessType::orderedNoun(app(SellerRepositoryContract::class)->find($checklist->sellerId)?->businessType())
            : BusinessType::Service->listingNoun();
    }

    private function openFor(ReviewSource $source, int $id): bool
    {
        $this->later();
        $this->source = $source->value;
        $this->subjectId = $id;
        $checklist = $this->checklist();

        if ($checklist === null || ! $checklist->isOpen()) {
            $this->later();

            return false;
        }

        // Named keys from the start, so the browser holds an object and not a list.
        $this->ratings = array_map(fn () => null, $checklist->remaining());
        $this->comments = array_map(fn () => '', $checklist->remaining());
        $this->open = true;

        return true;
    }

    private function checklist(): ?ReviewChecklist
    {
        $source = ReviewSource::tryFrom($this->source);
        $customer = app(ReviewPromptGate::class)->customer();

        return $source === null || $customer === null
            ? null
            : app(ReviewChecklistFinder::class)->find($source, $this->subjectId, (int) $customer->id);
    }

    /**
     * Only the parts still open are read, so a posted key that is not on the
     * order is never looked at.
     *
     * @param  list<string>  $keys
     * @return array<string, array{rating: int, body: string}>
     */
    private function answers(array $keys): array
    {
        $rules = $messages = $order = [];

        foreach ($keys as $key) {
            $order[] = "ratings.{$key}";
            $order[] = "comments.{$key}";
            $rules["ratings.{$key}"] = ['nullable', "required_with:comments.{$key}", 'integer', 'between:1,5'];
            $rules["comments.{$key}"] = ['nullable', 'string', 'max:2000'];
            $messages["ratings.{$key}.required_with"] = 'Choose the stars that go with your comment.';
            $messages["ratings.{$key}.integer"] = 'Choose a star rating from 1 to 5.';
            $messages["ratings.{$key}.between"] = 'Choose a star rating from 1 to 5.';
            $messages["comments.{$key}.string"] = 'Write your comment as text.';
            $messages["comments.{$key}.max"] = 'Your comment cannot exceed 2,000 characters.';
        }

        $this->validateAndFocus($rules, $messages, $order);

        $answers = [];

        foreach ($keys as $key) {
            if (filled($this->ratings[$key] ?? null)) {
                $answers[$key] = ['rating' => (int) $this->ratings[$key], 'body' => trim((string) ($this->comments[$key] ?? ''))];
            }
        }

        return $answers;
    }

    /** @param  list<Review>  $reviews */
    private function thanks(array $reviews): string
    {
        $waiting = array_filter($reviews, fn (Review $r): bool => $r->status !== ReviewStatus::Published);

        return $waiting === []
            ? "notify('Thank you — your review is published.')"
            : "notify('Thank you — part of your review will appear after a quick check by our team.')";
    }
}
