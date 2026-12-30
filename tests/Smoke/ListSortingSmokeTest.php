<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\DataTable;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Seller\Order\Livewire\CompletedOrders;
use Modules\Seller\Order\Livewire\IncomingOrders;
use Modules\Seller\Payout\Livewire\EarningsStatement;
use ReflectionMethod;
use Tests\Smoke\Concerns\MakesAnAdmin;
use Tests\Smoke\Concerns\OpensEveryScreen;
use Tests\TestCase;

/**
 * The heading a person presses decides the order of a list, whatever order its
 * repository query came with. Every list of both panels, every sortable column.
 *
 *   php artisan test tests/Smoke/ListSortingSmokeTest.php
 */
final class ListSortingSmokeTest extends TestCase
{
    use MakesAnAdmin, OpensEveryScreen, RefreshDatabase;

    public function test_the_order_lists_sort_by_the_heading_and_open_by_date(): void
    {
        Order::query()->forSeller((int) $this->store->id)->update(['seller_id' => $this->provider->id]);
        $delivered = $this->threeOrders('delivered');
        $placed = $this->threeOrders('placed');

        $screens = [
            [CompletedOrders::class, $delivered, [2, 1, 0], 'net_payout_paise'],
            [EarningsStatement::class, $delivered, [2, 1, 0], 'net_payout_paise'],
            [IncomingOrders::class, $placed, [0, 1, 2], 'grand_total_paise'],
        ];

        foreach ($screens as [$screen, $ids, $opening, $column]) {
            $list = Livewire::actingAs($this->owner)->test($screen);
            $this->assertSame(array_map(fn (int $i): int => $ids[$i], $opening), $this->ids($list), $screen.' opens by date');

            // ₹200, ₹900, ₹500: no date order gives these two.
            $this->assertSame([$ids[0], $ids[2], $ids[1]], $this->ids($list->call('sortBy', $column)), $screen);
            $this->assertSame([$ids[1], $ids[2], $ids[0]], $this->ids($list->call('sortBy', $column)), $screen);
        }
    }

    public function test_every_sortable_column_of_every_list_decides_its_order(): void
    {
        $lists = [];

        // The services list opens only for a service store, so the provider looks too.
        foreach ([['admin.', $this->anAdmin()], ['seller.', $this->owner], ['seller.', $this->providerOwner], ['seller.table-booking', $this->restaurantOwner], ['seller.lodging', $this->lodgeOwner], ['seller.trader', $this->traderOwner]] as [$prefix, $user]) {
            foreach ($this->screens($prefix) as $route) {
                $class = $this->componentOf($route);

                $params = $class !== null && is_subclass_of($class, DataTable::class) && ! isset($lists[$class])
                    ? $this->openableParams($route, $user)
                    : null;

                if ($params !== null) {
                    $lists[$class] = $this->checkList($class, $params, $user);
                }
            }
        }

        $this->assertGreaterThan(48, count($lists));
        $this->assertGreaterThan(250, array_sum($lists));
    }

    /** A column name from the address bar is looked up, never used. */
    public function test_an_unknown_sort_falls_back_to_the_default(): void
    {
        $list = Livewire::actingAs($this->owner)->withQueryParams(['sort' => 'id; drop table orders', 'dir' => 'sideways'])
            ->test(CompletedOrders::class)->assertOk();

        $this->assertSame('placed_at', $this->orders($list->instance())[0]['column']);
        $this->assertSame('desc', $this->orders($list->instance())[0]['direction']);
    }

    /** @param class-string<DataTable> $class */
    private function checkList(string $class, array $params, User $user): int
    {
        $list = Livewire::actingAs($user)->test($class, $params)->instance();
        $columns = array_filter($this->invoke($list, 'tableConfig')->columns, fn (Column $c): bool => $c->sortable);

        foreach ($columns as $column) {
            foreach (['asc', 'desc'] as $direction) {
                $list->sortColumn = $column->key;
                $list->sortDirection = $direction;
                $first = $this->orders($list)[0];
                $where = "{$class}: {$column->key} {$direction}";

                $this->assertSame($direction, $first['direction'], $where);

                if (is_string($first['column'])) { // stock is sorted by a subquery, see PanelStockSmokeTest
                    $expected = $this->invoke($list, 'storedColumn', $this->listQuery($list), $column->databaseColumn());
                    $this->assertSame($expected, $first['column'], $where);
                }

                $this->listQuery($list)->limit(5)->get();
            }
        }

        return count($columns);
    }

    /** @return list<array{column: mixed, direction: string}> */
    private function orders(DataTable $list): array
    {
        return $this->listQuery($list)->getQuery()->orders;
    }

    private function listQuery(DataTable $list): Builder
    {
        return $this->invoke($list, 'filteredQuery', $this->invoke($list, 'tableConfig'));
    }

    private function invoke(DataTable $list, string $method, mixed ...$arguments): mixed
    {
        return (new ReflectionMethod($list, $method))->invoke($list, ...$arguments);
    }

    /** @return list<int> */
    private function ids(mixed $list): array
    {
        return collect($list->viewData('rows')->items())->pluck('id')->map(fn ($id): int => (int) $id)->all();
    }

    /** @return list<int> Oldest first, worth ₹200, ₹900 and ₹500. */
    private function threeOrders(string $status): array
    {
        return array_map(function (int $day) use ($status): int {
            $order = $this->makeOrder([[$this->item, 1]]);
            $at = now()->subDays(20 - $day);
            $order->forceFill([
                'status' => $status, 'grand_total_paise' => [20000, 90000, 50000][$day], 'seller_payout_paise' => [20000, 90000, 50000][$day],
                'placed_at' => $at, 'delivered_at' => $status === 'delivered' ? $at : null,
            ])->save();

            return (int) $order->id;
        }, [0, 1, 2]);
    }
}
