<?php

declare(strict_types=1);

namespace App\Actions\Engagement;

use App\Models\ReviewPrompt;
use App\Support\IstDate;
use Illuminate\Database\Eloquent\Builder;

/**
 * Stamps today (IST) on a prompt as it is shown. False when another tab or
 * device showed it first: the where clause decides, not a read before it.
 */
final class ClaimReviewPromptAction
{
    public function handle(ReviewPrompt $prompt): bool
    {
        $today = IstDate::forInput(IstDate::today());

        return ReviewPrompt::query()
            ->whereKey($prompt->id)
            ->whereNull('closed_at')
            ->where(fn (Builder $q) => $q->whereNull('last_prompted_on')->orWhere('last_prompted_on', '<', $today))
            ->update(['last_prompted_on' => $today]) === 1;
    }
}
