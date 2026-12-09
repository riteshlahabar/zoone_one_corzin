<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\GstRate;
use Illuminate\Database\Eloquent\Builder;

interface GstRateRepositoryContract
{
    /** Every rate, with how many products and categories use it. */
    public function listQuery(): Builder;

    public function find(int $id): ?GstRate;

    /** Active rates for a select: id => "GST 18%". @return array<int, string> */
    public function options(): array;

    /** Products or categories still pointing at this rate. */
    public function usageCount(GstRate $rate): int;
}
