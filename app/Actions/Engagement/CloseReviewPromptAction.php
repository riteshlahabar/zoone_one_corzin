<?php

declare(strict_types=1);

namespace App\Actions\Engagement;

use App\Enums\ReviewSource;
use App\Models\ReviewPrompt;

/** The popup never comes back for this order or booking: something was reviewed, or it may not be any more. */
final class CloseReviewPromptAction
{
    public function handle(ReviewSource $source, int $id): void
    {
        ReviewPrompt::query()
            ->where($source->column(), $id)
            ->whereNull('closed_at')
            ->update(['closed_at' => now()]);
    }
}
