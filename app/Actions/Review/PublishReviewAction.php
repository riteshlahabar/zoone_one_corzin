<?php

declare(strict_types=1);

namespace App\Actions\Review;

use App\Enums\ReviewStatus;
use App\Models\Review;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** An admin lets a waiting (or previously hidden) review go public. */
final class PublishReviewAction
{
    public function handle(Review $review, User $admin): Review
    {
        return DB::transaction(function () use ($review, $admin): Review {
            $fresh = Review::query()->whereKey($review->id)->lockForUpdate()->firstOrFail();

            $fresh->status = ReviewStatus::Published;
            $fresh->hide_reason = null;
            $fresh->moderated_at = now();
            $fresh->moderated_by = $admin->id;
            $fresh->save();

            return $fresh;
        });
    }
}
