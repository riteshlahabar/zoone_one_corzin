<?php

declare(strict_types=1);

namespace Tests\Smoke\TableBooking;

use App\Actions\TableBooking\CreateTableSlotsAction;
use App\Exceptions\TableBookingRefusedException;
use Closure;

/**
 * Sunday 27/12/2026, which has no weekly slot: A 12:00 PM table only,
 * B 02:00 PM table + food only, C 07:00 PM both. Needs SetsUpARestaurant.
 */
trait OffersSlotOptions
{
    private const SUNDAY = '2026-12-27';

    private function makeOptionSlots(): void
    {
        foreach ([['12:00', '13:00', ['table']], ['14:00', '15:00', ['food']], ['19:00', '20:00', ['table', 'food']]] as [$from, $to, $options]) {
            app(CreateTableSlotsAction::class)->handle($this->store->id, $this->slotForm([
                'from' => self::SUNDAY, 'to' => self::SUNDAY, 'weekly' => false, 'days' => [7], 'breaks' => [],
                'from_time' => $from, 'to_time' => $to, 'options' => $options,
            ]));
        }
    }

    private function refusesOption(string $field, Closure $attempt, string $words): void
    {
        try {
            $attempt();
            $this->fail('Expected a refusal on '.$field.'.');
        } catch (TableBookingRefusedException $e) {
            $this->assertSame($field, $e->field);
            $this->assertStringContainsString($words, $e->getMessage());
        }
    }
}
