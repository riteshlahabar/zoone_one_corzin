<?php

declare(strict_types=1);

namespace Modules\Customer\Home\Livewire;

use App\Models\Item;
use App\Repositories\Contracts\PopularItemRepositoryContract;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Modules\Customer\Cart\Livewire\Concerns\AddsFromCards;
use Modules\Customer\Catalog\Livewire\Concerns\BuildsListingCards;
use Modules\Customer\Shell\Concerns\ReadsCustomerLocation;

/**
 * The home page's "Popular products" strip, nested in Storefront.
 *
 * A component of its own because its cards have buttons: a tap on Add reads
 * and draws these few cards again, and the banner, the map and the stores
 * around them are left as they are.
 *
 * Which items, and in what order, is PopularItemRepository's answer, for the
 * header's location. The page is public and takes nothing from the browser
 * but the item id of a pressed button (AddsFromCards).
 */
final class PopularProducts extends Component
{
    use AddsFromCards;
    use BuildsListingCards;
    use ReadsCustomerLocation;

    /** One row of four, as the design has it. */
    private const CARDS = 4;

    public function render(PopularItemRepositoryContract $popular): View
    {
        $pincode = $this->locationPincode();

        return view('customer::home.popular-products', [
            'productCards' => $popular->popularPubliclyListed(self::CARDS, $pincode)
                ->map(fn (Item $item): array => $this->listingCard($item))
                ->all(),
            'inCart' => $this->cardQuantities(),
            'locationLabel' => $pincode,
        ]);
    }

    /** Where a guest who pressed Add comes back to after signing in. */
    protected function signInReturnUrl(): string
    {
        return route('customer.home');
    }
}
