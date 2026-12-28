<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire\Concerns;

use App\Models\Item;
use App\Pricing\Data\CommissionRate;
use App\Pricing\ItemCommissionRate;
use App\Support\Money;
use App\Support\YouWillReceive;
use Livewire\Attributes\Renderless;
use Modules\Seller\Shell\CurrentStore;

/**
 * Meesho point 3: "You will receive ₹X" under a price box, worked out by the
 * same rule an order or a booking is charged by (ItemCommissionRate,
 * CommissionCharge). The line is drawn with the page and asked for again as
 * the seller types (seller-catalog::receive-line), without drawing the page.
 *
 * A screen using this says which item the price is for: its subcategory and
 * GST rate decide the commission.
 */
trait ShowsWhatYouReceive
{
    /** Paise are an unsigned integer column: a higher price could not be saved. */
    private const RECEIVE_MAX_RUPEES = 42949672;

    /** Per request only: Livewire never serialises a private property. */
    private ?CommissionRate $receiveRate = null;

    abstract protected function receiveItem(): Item;

    /**
     * @param  string  $for  'unit' (a product or dish), 'booking' (a service) or 'visit' (a visit fee)
     * @return array{text: string, note: string, warn: bool} empty text for no usable price
     */
    #[Renderless]
    public function receiveLine(mixed $price = '', string $for = 'unit'): array
    {
        $price = is_scalar($price) ? trim((string) $price) : '';

        if (! is_numeric($price) || (float) $price <= 0 || (float) $price > self::RECEIVE_MAX_RUPEES) {
            return ['text' => '', 'note' => '', 'warn' => false];
        }

        $money = Money::fromRupees($price);

        if ($for === 'visit') {
            return YouWillReceive::forVisitFee($money);
        }

        return YouWillReceive::forPrice($this->receiveRate(), $money, $for === 'booking' ? 'booking' : 'unit');
    }

    /**
     * The item as the form has it. The subcategory counts only if it is one
     * this store sells in, as saving would require; without one the item is
     * charged as it is listed, by the store's main category.
     */
    private function receiveItemAsTyped(?int $gstRateId): Item
    {
        $category = (int) ($this->form['category_id'] ?? 0);

        return new Item([
            'category_id' => array_key_exists($category, $this->subcategoryChoices()) ? $category : $this->store()->category_id,
            'gst_rate_id' => $gstRateId,
        ]);
    }

    private function receiveRate(): CommissionRate
    {
        return $this->receiveRate ??= app(ItemCommissionRate::class)->for(
            app(CurrentStore::class)->withVertical() ?? abort(404),
            $this->receiveItem(),
        );
    }
}
