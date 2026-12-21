<?php

declare(strict_types=1);

namespace Tests\Smoke\TableBooking;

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
use App\TableBooking\TableBookingSettings;
use Carbon\CarbonImmutable;
use Tests\Smoke\Concerns\BuildsASellerStore;

/**
 * A restaurant with tables for 2, 4 and 6, lunch 12-3 PM and dinner 7-11 PM
 * from Monday to Saturday. The clock stands at Monday 21/12/2026, 10 AM.
 */
trait SetsUpARestaurant
{
    use BuildsASellerStore;

    private User $diner;

    /** @var array<string, DiningTable> */
    private array $tables = [];

    private function setUpRestaurant(bool $auto = true): void
    {
        $this->travelTo($this->at('2026-12-21 10:00'));
        $this->buildApprovedStore('restaurant', BusinessType::Food);
        $this->diner = $this->person('Asha');

        foreach (['T1' => 2, 'T2' => 4, 'T3' => 6] as $name => $seats) {
            $this->tables[$name] = app(SaveDiningTableAction::class)->handle($this->store->id, new DiningTableData($name, $seats, DiningArea::Indoor, true));
        }

        $this->confirms($auto);
    }

    private function confirms(bool $auto, bool $enabled = true): void
    {
        $day = [['opens' => '12:00', 'closes' => '15:00'], ['opens' => '19:00', 'closes' => '23:00']];
        app(SaveTableBookingSetupAction::class)->handle($this->store->id, new TableBookingSettings($enabled, $auto, 90), array_fill(1, 6, $day));
    }

    private function book(string $when, int $guests = 2, ?User $diner = null): TableBooking
    {
        return app(PlaceTableBookingAction::class)->handle(new PlaceTableBookingData(
            ($diner ?? $this->diner)->id, $this->store->id, $this->at($when), $guests, 'Asha', '9811122233', null,
        ));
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
