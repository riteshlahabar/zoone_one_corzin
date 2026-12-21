<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\DeliveryType;
use App\Models\Address;
use App\Models\Item;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Customer\Checkout\Livewire\CheckoutPage;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\TestCase;

/**
 * The two things a customer fills in on /checkout: the inline add-address form
 * and the fulfilment choice. Reaching the screen and placing the order are
 * CustomerCheckoutScreenSmokeTest.
 *
 *   php artisan test --filter=CustomerCheckoutAddressFormSmokeTest
 */
final class CustomerCheckoutAddressFormSmokeTest extends TestCase
{
    use BuildsACustomerBasket;
    use RefreshDatabase;

    private Item $item;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('checkout-form');

        $this->item = $this->makePublishedItem(price: '200');
    }

    /** One message per field per rule, and the first one is scrolled to. */
    public function test_the_inline_address_form_reports_a_message_per_field(): void
    {
        $this->addToBasket($this->item, 2);

        Livewire::actingAs($this->customer)
            ->test(CheckoutPage::class)
            ->call('showAddressForm')
            ->set('form.contact_phone', '12345')
            ->call('saveAddress')
            ->assertHasErrors([
                'form.contact_name' => 'required',
                'form.contact_phone' => 'regex',
                'form.address_line' => 'required',
                'form.city' => 'required',
                'form.pincode' => 'required',
            ])
            ->assertSee('Please enter the name of the person receiving this order.')
            ->assertSee('Enter a 10-digit mobile number starting with 6, 7, 8 or 9.')
            ->assertDispatched('crud-focus-invalid', field: 'form.contact_name');

        $this->assertSame(0, Address::query()->count());
    }

    public function test_a_pincode_that_starts_with_zero_is_refused(): void
    {
        $this->addToBasket($this->item, 2);

        Livewire::actingAs($this->customer)
            ->test(CheckoutPage::class)
            ->call('showAddressForm')
            ->set('form.contact_name', 'Smoke Customer')
            ->set('form.contact_phone', '9900110044')
            ->set('form.address_line', '14 Market Lane')
            ->set('form.city', 'Pune')
            ->set('form.pincode', '011001')
            ->call('saveAddress')
            ->assertHasErrors(['form.pincode' => 'regex'])
            ->assertSee('Enter a valid 6-digit Indian PIN code, for example 411001.');

        $this->assertSame(0, Address::query()->count());
    }

    public function test_an_address_added_here_is_filed_under_the_signed_in_account(): void
    {
        $this->addToBasket($this->item, 2);

        $screen = Livewire::actingAs($this->customer)
            ->test(CheckoutPage::class)
            ->call('showAddressForm')
            ->set('form.label', 'Work')
            ->set('form.contact_name', 'Smoke Customer')
            ->set('form.contact_phone', '9900110044')
            ->set('form.address_line', '14 Market Lane')
            ->set('form.city', 'Pune')
            ->set('form.pincode', '411001')
            ->call('saveAddress')
            ->assertHasNoErrors()
            ->assertSet('addingAddress', false);

        $address = Address::query()->sole();

        $this->assertSame((int) $this->customer->id, (int) $address->customer_id);
        $this->assertSame('Work', $address->label);
        $this->assertTrue($address->is_default, 'the first saved address is the default');
        $this->assertNull($address->lat, 'a typed address has no pin until one is dropped');

        $screen->assertSet('addressId', (int) $address->id);

        // And it can be placed with straight away.
        $screen->call('placeOrder');

        $this->assertSame(43000, Order::query()->sole()->grand_total_paise);
    }

    public function test_the_address_book_can_be_searched(): void
    {
        $this->addToBasket($this->item, 2);
        $this->makeAddress(['address_line' => '7 Garden Street']);
        $this->makeAddress(['label' => 'Office', 'city' => 'Mumbai', 'pincode' => '400001']);

        Livewire::actingAs($this->customer)
            ->test(CheckoutPage::class)
            ->assertSee('Office')
            ->set('addressSearch', 'mumbai')
            ->assertSee('Office')
            ->assertDontSee('7 Garden Street')
            ->set('addressSearch', '')
            ->assertSee('7 Garden Street');
    }

    public function test_a_fulfilment_the_store_does_not_offer_is_ignored(): void
    {
        $cart = $this->addToBasket($this->item, 2);

        // The fixture store delivers only.
        Livewire::actingAs($this->customer)
            ->test(CheckoutPage::class)
            ->call('chooseFulfilment', $cart->id, 'pickup')
            ->assertSet("fulfilments.{$cart->id}", DeliveryType::Seller->value)
            ->call('chooseFulfilment', $cart->id, 'both')
            ->assertSet("fulfilments.{$cart->id}", DeliveryType::Seller->value);
    }

    public function test_pickup_at_a_store_that_offers_it_costs_nothing(): void
    {
        $this->store->update(['delivery_type' => DeliveryType::Both->value]);
        $cart = $this->addToBasket($this->item, 2);

        Livewire::actingAs($this->customer)
            ->test(CheckoutPage::class)
            ->call('chooseFulfilment', $cart->id, DeliveryType::Pickup->value)
            ->assertSee('Self Pickup')
            ->assertDontSeeHtml('<strong>Free</strong>')
            ->assertDontSeeHtml('<strong>Free Delivery</strong>')
            ->call('placeOrder');

        $order = Order::query()->sole();

        $this->assertSame(DeliveryType::Pickup, $order->delivery_type);
        $this->assertSame(0, $order->delivery_fee_paise);
        $this->assertSame(40000, $order->grand_total_paise);
        $this->assertNull($order->delivery_address_line);
    }

    public function test_a_basket_under_the_stores_floor_cannot_be_placed(): void
    {
        $this->addToBasket($this->makePublishedItem('Single cup', '40'), 1);
        $this->makeAddress(['address_line' => '7 Garden Street']);

        Livewire::actingAs($this->customer)
            ->test(CheckoutPage::class)
            ->assertSee('to meet the minimum order requirement.')
            ->call('placeOrder')
            ->assertSee('Add ₹59.00 more from '.$this->store->store_name.' to meet the minimum order requirement.');

        $this->assertSame(0, Order::query()->count());
    }
}
