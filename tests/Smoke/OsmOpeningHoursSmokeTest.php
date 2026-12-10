<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Places\OpeningHours;
use Carbon\CarbonImmutable;
use Tests\TestCase;

/**
 * "Open now" reads only simple OSM opening_hours; anything else is unknown.
 *
 *   php artisan test --filter=OsmOpeningHoursSmokeTest
 */
final class OsmOpeningHoursSmokeTest extends TestCase
{
    /** A Wednesday, 10:30 IST. */
    private function wednesdayMorning(): CarbonImmutable
    {
        return CarbonImmutable::parse('2026-12-09 10:30', 'Asia/Kolkata');
    }

    public function test_simple_values_are_read(): void
    {
        $now = $this->wednesdayMorning();

        $this->assertTrue(OpeningHours::isOpen('24/7', $now));
        $this->assertTrue(OpeningHours::isOpen('Mo-Sa 09:00-21:00', $now));
        $this->assertFalse(OpeningHours::isOpen('Mo-Sa 11:00-21:00', $now));
        $this->assertTrue(OpeningHours::isOpen('08:00-12:00,16:00-20:00', $now));
        $this->assertFalse(OpeningHours::isOpen('Mo-Fr 09:00-18:00; We off', $now));
        $this->assertFalse(OpeningHours::isOpen('Sa,Su 09:00-18:00', $now));
        $this->assertTrue(OpeningHours::isOpen('Sa-We 09:00-18:00', $now));
    }

    public function test_complex_or_empty_values_are_unknown(): void
    {
        $now = $this->wednesdayMorning();

        $this->assertNull(OpeningHours::isOpen(null, $now));
        $this->assertNull(OpeningHours::isOpen('Mo-Fr 09:00-18:00; PH off', $now));
        $this->assertNull(OpeningHours::isOpen('Mo-Su 22:00-02:00', $now));
        $this->assertNull(OpeningHours::isOpen('sunrise-sunset', $now));
        $this->assertNull(OpeningHours::isOpen('Jan-Mar Mo 10:00-12:00', $now));
    }
}
