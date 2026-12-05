<?php

declare(strict_types=1);

namespace Tests\Smoke\Concerns;

use App\Actions\Cart\AddToCartAction;
use App\Actions\Customer\Data\AddressData;
use App\Actions\Customer\SaveAddressAction;
use App\Models\Address;
use App\Models\Cart;
use App\Models\Item;
use App\Models\User;

/**
 * The customer side of the order fixture: a store that trades round the clock,
 * charges ₹30 to deliver, and a basket helper that goes through the real
 * AddToCartAction so no test can build a cart the domain would have refused.
 *
 * The trading window is widened on purpose. Seller::isOpenNow() reads the IST
 * clock, and the default 09:00–21:00 window would make every checkout test
 * fail overnight.
 */
trait BuildsACustomerBasket
{
    use BuildsAnOrder;

    private function buildBasketFixture(string $emailPrefix): void
    {
        $this->buildOrderFixture($emailPrefix);

        $this->store->update([
            'opens_at' => '00:00:00',
            'closes_at' => '23:59:59',
            'delivery_fee_paise' => 3000,
        ]);

        $this->store->refresh();
    }

    /** One item in the basket, through the action a screen would call. */
    private function addToBasket(Item $item, int $quantity = 1, ?User $customer = null): Cart
    {
        return app(AddToCartAction::class)->handle($customer ?? $this->customer, $item, $quantity);
    }

    /**
     * An address inside the store's zone. The store sits at 411001 with a 5 km
     * radius, so the default pin is a few hundred metres away.
     *
     * @param  array<string, mixed>  $overrides
     */
    private function makeAddress(array $overrides = [], ?User $customer = null): Address
    {
        return app(SaveAddressAction::class)->handle(
            $customer ?? $this->customer,
            AddressData::fromArray([
                'label' => 'Home',
                'contact_name' => 'Smoke Customer',
                'contact_phone' => '9900110044',
                'address_line' => '14 Market Lane',
                'city' => 'Pune',
                'pincode' => '411001',
                'lat' => '18.5230000',
                'lng' => '73.8590000',
                ...$overrides,
            ]),
        );
    }
}
