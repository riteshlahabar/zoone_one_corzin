<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Models\Item;
use App\Repositories\Contracts\ItemRepositoryContract;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * The bulk price change behind menu 4.
 *
 * It adjusts by a percentage rather than setting one amount: the selected rows
 * are different products at different prices, so a single flat price across
 * them would be meaningless. Rounding stays inside Money, to the paisa.
 */
final class AdjustItemPricesAction
{
    public function __construct(private readonly ItemRepositoryContract $items) {}

    /**
     * @param  list<int>  $itemIds
     * @param  float  $percent  signed, -50 cuts prices by half, 10 raises them a tenth
     * @return int how many rows were repriced
     *
     * The ids are taken as given — this is an admin use case, and the panel is
     * already behind EnsureAdmin. A seller screen reusing this MUST narrow the
     * ids to its own store first, or it is an IDOR on someone else's catalog.
     */
    public function handle(array $itemIds, float $percent): int
    {
        $this->assertSanePercent($percent);

        $items = $this->items->findMany($itemIds);

        if ($items->isEmpty()) {
            return 0;
        }

        return DB::transaction(function () use ($items, $percent): int {
            $changed = 0;

            foreach ($items as $item) {
                $changed += $this->reprice($item, $percent) ? 1 : 0;
            }

            return $changed;
        });
    }

    /** Skips a row whose price does not actually move, so the count is honest. */
    private function reprice(Item $item, float $percent): bool
    {
        $current = $item->price();
        $target = $current->add($current->percentOf($percent));

        if ($target->equals($current)) {
            return false;
        }

        // A cut can only reach zero; the column is unsigned.
        $item->update([
            'price_paise' => $target->isNegative() ? Money::zero()->toPaise() : $target->toPaise(),
        ]);

        return true;
    }

    private function assertSanePercent(float $percent): void
    {
        if ($percent <= -100.0 || $percent > 100.0) {
            throw new InvalidArgumentException(
                'A bulk price change must be between -99.99% and 100%.'
            );
        }

        if ($percent === 0.0) {
            throw new InvalidArgumentException('A 0% change would reprice nothing.');
        }
    }
}
