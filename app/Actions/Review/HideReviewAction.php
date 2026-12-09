<?php

declare(strict_types=1);

namespace App\Actions\Review;

use App\Enums\ReviewHideReason;
use App\Enums\ReviewStatus;
use App\Models\Review;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * An admin takes a review off the storefront. A reason from
 * ReviewHideReason is compulsory and stored: "the rating is low" is not one.
 */
final class HideReviewAction
{
    public function handle(Review $review, ReviewHideReason $reason, User $admin): Review
    {
        return DB::transaction(function () use ($review, $reason, $admin): Review {
            $fresh = Review::query()->whereKey($review->id)->lockForUpdate()->firstOrFail();

            $fresh->status = ReviewStatus::Hidden;
            $fresh->hide_reason = $reason;
            $fresh->moderated_at = now();
            $fresh->moderated_by = $admin->id;
            $fresh->save();

            return $fresh;
        });
    }
}
