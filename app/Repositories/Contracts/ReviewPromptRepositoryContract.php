<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\ReviewPrompt;

interface ReviewPromptRepositoryContract
{
    /**
     * The popup this customer is due now: the newest one still open, or null
     * when any was shown to them today (IST). One indexed query.
     */
    public function dueFor(int $customerId): ?ReviewPrompt;
}
