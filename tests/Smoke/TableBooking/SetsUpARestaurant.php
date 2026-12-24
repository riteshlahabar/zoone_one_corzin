<?php

declare(strict_types=1);

namespace Tests\Smoke\TableBooking;

use App\Actions\TableBooking\CreateTableSlotsAction;
use App\Actions\TableBooking\Data\DiningTableData;
use App\Actions\TableBooking\Data\PlaceTableBookingData;
use App\Actions\TableBooking\PlaceTableBookingAction;
use App\Actions\TableBooking\SaveDiningTableAction;
use App\Actions\TableBooking\SaveTableBookingSetupAction;
use App\Enums\BusinessType;
use App\Enums\DiningArea;
use App\Enums\UserRole;
use App\Models\DiningTable;
use App\Models\TableBooking;
use App\Models\User;
use App\TableBooking\TableCalendar;
use Carbon\CarbonImmutable;
use Tests\Smoke\Concerns\BuildsASellerStore;

/**
 * A restaurant with tables for 2, 4 and 6 and slots of one hour, 2 tables
 * each, every Monday to Saturday: 12:00 PM to 11:00 PM with a 30 minute gap
 * and a break from 3 PM to 7 PM, so 12:00 PM, 01:30 PM, 07:00 PM, 08:30 PM
 * and 10:00 PM. The clock stands at Monday 21/12/2026, 10 AM.
 */
trait SetsUpARestaurant
{
    use BuildsASellerStore;

    private User $diner;

    /** @var array<string, DiningTable> */
    private array $tables = [];

    private function setUpRestaurant(): void
    {
        $this->travelTo($this->at('2026-12-21 10:00'));
        $this->buildApprovedStore('restaurant', BusinessType::Food);
        $this->diner = $this->person('Asha');

        foreach (['T1' => 2, 'T2' => 4, 'T3' => 6] as $name => $seats) {
            $this->tables[$name] = app(SaveDiningTableAction::class)->handle($this->store->id, new DiningTableData($name, $seats, DiningArea::Indoor, true));
        }

        app(CreateTableSlotsAction::class)->handle($this->store->id, $this->slotForm());
        $this->takeBookings();
    }

    /** @param  array<string, mixed>  $change */
    private function slotForm(array $change = []): array
    {
        return [
            'from' => '2026-12-21', 'to' => '', 'weekly' => true, 'days' => [1, 2, 3, 4, 5, 6],
            'from_time' => '12:00', 'to_time' => '23:00', 'breaks' => [['from' => '15:00', 'to' => '19:00']],
            'length' => '60', 'gap' => '30', 'tables' => '2', 'options' => ['table', 'food'], ...$change,
        ];
    }

    private function takeBookings(bool $enabled = true): void
    {
        app(SaveTableBookingSetupAction::class)->handle($this->store->id, $enabled);
    }

    private function book(string $when, int $guests = 2, ?User $diner = null): TableBooking
    {
        return app(PlaceTableBookingAction::class)->handle(new PlaceTableBookingData(
            ($diner ?? $this->diner)->id, $this->store->id, $this->at($when), $guests, $this->tableFor($when, $guests), 'Asha', '9811122233', null,
        ));
    }

    /** The table a customer taps here: the smallest free one that seats them; T1 when the time offers none. */
    private function tableFor(string $when, int $guests = 2): int
    {
        $at = $this->at($when);
        $times = app(TableCalendar::class)->on($this->store->id, $at, $guests)->times;

        return (int) ($times[$at->format('H:i')]['table'] ?? $this->tables['T1'])->id;
    }

    private function at(string $when): CarbonImmutable
    {
        return CarbonImmutable::parse($when, 'Asia/Kolkata');
    }

    private function person(string $name, UserRole $role = UserRole::Customer): User
    {
        return User::query()->create([
            'name' => $name, 'email' => strtolower($name).'@table.test', 'password' => 'password', 'role' => $role, 'is_active' => true,
        ]);
    }
}
