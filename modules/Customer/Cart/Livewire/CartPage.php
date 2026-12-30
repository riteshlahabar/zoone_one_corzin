<?php

declare(strict_types=1);

namespace Modules\Customer\Cart\Livewire;

use App\Models\Cart;
use App\Models\CartLine;
use App\Pricing\Data\PricedCart;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Modules\Customer\Shell\Concerns\AppliesCoupons;

/**
 * The basket screen — one card per store, because one cart is one store.
 *
 * It owns exactly one number, how many of each line, and the tick saying which
 * lines go to the next checkout (PicksCartLines). Every rupee on the page
 * is CartPricer's answer, recomputed from the catalog on each render, so there
 * is no price, fee, discount or total the browser could post. The screen never
 * loads a cart or a line by id alone either: CartRepository joins on the
 * signed-in customer, so another account's line id matches nothing.
 *
 * Reading baskets and pricing them is PricesTheBaskets; changing them is
 * EditsCartLines. The services added to book are ShowsAddedServices, apart
 * from every basket and total. This class holds the state and the field rules
 * and nothing else.
 */
#[Layout('customer::layouts.app')]
#[Title('Shopping Cart')]
final class CartPage extends Component
{
    use AppliesCoupons;
    use Concerns\EditsCartLines;
    use Concerns\PicksCartLines;
    use Concerns\PricesTheBaskets;
    use Concerns\ShowsAddedServices;

    /**
     * Quantity per cart line id — the only value this screen sends to the
     * server. Keys are line ids the repository has already proved belong to
     * the signed-in customer; a key that does not is a 404, not a write.
     *
     * @var array<int, mixed>
     */
    public array $quantities = [];

    public function mount(): void
    {
        $this->applyPendingCoupons();
    }

    public function render(): View
    {
        $baskets = $this->baskets();

        $this->rememberQuantities($baskets);

        $rollup = $this->rollup($baskets);
        $serviceShops = $this->addedServices();

        return view('customer::cart.page', [
            'baskets' => $baskets,
            'rollup' => $rollup,
            'serviceShops' => $serviceShops,
            'itemCount' => $rollup['units'] + array_sum(array_map(fn (array $shop): int => count($shop['services']), $serviceShops)),
        ]);
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'quantities.*' => ['required', 'integer', 'min:1', 'max:'.CartLine::MAX_QUANTITY],
        ];
    }

    /**
     * One message per rule, written for the person reading it. Zero is not a
     * quantity in this domain, so the min message names the way out instead of
     * telling them a number is too small.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'quantities.*.required' => 'Please enter how many you want, or use Remove to take this item out.',
            'quantities.*.integer' => 'Enter a whole number of units, for example 2.',
            'quantities.*.min' => 'The smallest quantity is 1 — use Remove to take this item out of your cart.',
            'quantities.*.max' => 'You can order at most '.CartLine::MAX_QUANTITY.' of one item.',
        ];
    }

    private function customerId(): int
    {
        return (int) Auth::id();
    }

    /**
     * Seeds the inputs from the stored quantities and drops keys whose line is
     * gone. `??=` on purpose: a value the customer is mid-way through editing
     * — including one that just failed validation — must survive the re-render
     * so they can see what they typed and the message under it.
     *
     * @param  list<array{cart: Cart, priced: PricedCart}>  $baskets
     */
    private function rememberQuantities(array $baskets): void
    {
        $live = [];

        foreach ($baskets as $basket) {
            foreach ($basket['priced']->lines as $line) {
                $live[$line->cartLineId] = true;
                $this->quantities[$line->cartLineId] ??= $line->quantity;
            }
        }

        $this->quantities = array_intersect_key($this->quantities, $live);
    }
}
