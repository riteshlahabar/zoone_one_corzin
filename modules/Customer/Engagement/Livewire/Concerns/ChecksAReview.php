<?php

declare(strict_types=1);

namespace Modules\Customer\Engagement\Livewire\Concerns;

use App\Enums\ReviewStatus;

/** What a review form asks for, and what it says when it is saved. */
trait ChecksAReview
{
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

    private function thankForReview(int $rating, bool $editing): void
    {
        $live = $rating >= ReviewStatus::AUTO_PUBLISH_FROM;

        $this->js(match (true) {
            $live && $editing => "notify('Your review was updated.')",
            $live => "notify('Thanks — your review is published.')",
            default => "notify('Thanks — your review will appear after a quick check by our team.')",
        });
    }
}
