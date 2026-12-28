<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\ServiceDuration;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** php artisan test --filter=ExactDurationLabelTest */
final class ExactDurationLabelTest extends TestCase
{
    /** @return list<array{0: ?int, 1: ?int, 2: string}> */
    public static function lengths(): array
    {
        return [
            [null, null, ''], [null, 45, '45 min'], [75, 75, '75 min'], [30, 45, '30–45 min'], [60, 119, '60–119 min'],
            [120, 120, '2 hr'], [null, 135, '2 hr 15 min'], [45, 180, '45 min – 3 hr'],
        ];
    }

    #[DataProvider('lengths')]
    public function test_a_length_is_told_to_the_minute(?int $min, ?int $max, string $label): void
    {
        $this->assertSame($label, (new ServiceDuration($min, $max))->exactLabel());
    }
}
