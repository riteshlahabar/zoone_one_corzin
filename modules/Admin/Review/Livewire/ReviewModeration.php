<?php

declare(strict_types=1);

namespace Modules\Admin\Review\Livewire;

use App\Actions\Review\HideReviewAction;
use App\Actions\Review\PublishReviewAction;
use App\Enums\ReviewHideReason;
use App\Models\Review;
use App\Repositories\Contracts\ReviewRepositoryContract;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * One review and the decision on it: publish, or hide with one of the
 * ReviewHideReason grounds. A low rating alone is not a ground.
 */
#[Layout('cuba.layouts.master')]
class ReviewModeration extends Component
{
    #[Locked]
    public int $reviewId;

    public bool $hiding = false;

    public string $reason = '';

    public function mount(int $id): void
    {
        abort_if(app(ReviewRepositoryContract::class)->findForModeration($id) === null, 404);

        $this->reviewId = $id;
    }

    public function publish(): void
    {
        $review = $this->review() ?? abort(404);
        app(PublishReviewAction::class)->handle($review, auth()->user());

        $this->done('The review is now public and counts in the store rating.');
    }

    public function askHide(): void
    {
        $this->hiding = true;
        $this->reason = '';
        $this->resetValidation();
    }

    public function cancelHide(): void
    {
        $this->hiding = false;
        $this->resetValidation();
    }

    public function hide(): void
    {
        $this->validate(
            ['reason' => ['required', Rule::enum(ReviewHideReason::class)]],
            [
                'reason.required' => 'Choose why this review breaks the rules.',
                'reason.enum' => 'Choose one of the listed reasons.',
            ],
        );

        $review = $this->review() ?? abort(404);
        app(HideReviewAction::class)->handle($review, ReviewHideReason::from($this->reason), auth()->user());

        $this->done('The review is hidden from customers.');
    }

    public function render(): View
    {
        $review = $this->review() ?? abort(404);

        return view('admin::review.show', [
            'review' => $review,
            'reasons' => ReviewHideReason::cases(),
        ])->layoutData([
            'pageTitle' => 'Review',
            'breadcrumbs' => [
                ['label' => 'Customer reviews', 'route' => 'admin.review.index'],
                ['label' => (string) $review->seller?->store_name],
            ],
        ]);
    }

    private function done(string $message): void
    {
        session()->flash('success', $message);
        $this->redirectRoute('admin.review.show', ['id' => $this->reviewId], navigate: true);
    }

    private function review(): ?Review
    {
        return app(ReviewRepositoryContract::class)->findForModeration($this->reviewId);
    }
}
