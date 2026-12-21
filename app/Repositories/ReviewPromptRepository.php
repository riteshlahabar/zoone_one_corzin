<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\ReviewPrompt;
use App\Repositories\Contracts\ReviewPromptRepositoryContract;
use App\Support\IstDate;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;

final class ReviewPromptRepository implements ReviewPromptRepositoryContract
{
    public function dueFor(int $customerId): ?ReviewPrompt
    {
        return ReviewPrompt::query()
            ->where('customer_id', $customerId)
            ->whereNull('closed_at')
            ->whereNotExists(fn (QueryBuilder $shown) => $shown
                ->from('review_prompts as shown')
                ->where('shown.customer_id', $customerId)
                ->where('shown.last_prompted_on', IstDate::forInput(IstDate::today())))
            ->orderByDesc('id')
            ->first();
    }
}
