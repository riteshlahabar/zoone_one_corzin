<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Catalog\Data\VariantData;
use App\Actions\Catalog\SaveItemVariantAction;
use App\Enums\DeliveryType;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Repositories\Contracts\BusinessSettingRepositoryContract;
use App\Support\LikePattern;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Admin\Order\Livewire\OrderDetail as AdminOrder;
use Modules\Admin\Order\Livewire\OrderList;
use Modules\Admin\Seller\Livewire\SellerList;
use Modules\Customer\Account\Livewire\LoginRegister;
use Modules\Customer\Checkout\Livewire\CheckoutPage;
use Modules\Customer\Order\Livewire\OrderHistory;
use Modules\Customer\Order\Livewire\OrderTracking;
use Modules\Seller\Order\Livewire\ActiveOrders;
use Modules\Seller\Order\Livewire\OrderDetail as SellerOrder;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\Smoke\Concerns\DrivesCustomerOrders;
use Tests\Smoke\Concerns\MakesAnAdmin;
use Tests\TestCase;

/**
 * Small faults from the first Chrome round: wildcards in a search, the chosen
 * option at checkout, pickup wording, the 404 page and registration messages.
 *
 *   php artisan test --filter=ChromeRoundLeftovers
 */
final class ChromeRoundLeftoversSmokeTest extends TestCase
{
    use BuildsACustomerBasket, DrivesCustomerOrders, MakesAnAdmin, RefreshDatabase;

    public function test_wildcards_are_searched_as_plain_text(): void
    {
        $this->buildBasketFixture('leftover-search');
        $order = $this->pickupOrder(OrderStatus::Placed);

        foreach (['%', '_'] as $wildcard) {
            Livewire::actingAs($this->anAdmin())->test(SellerList::class)
                ->assertSee($this->store->store_name)
                ->set('search', $wildcard)->assertDontSee($this->store->store_name);
            Livewire::actingAs($this->customer)->test(OrderHistory::class)
                ->assertSee($order->order_number)
                ->set('search', $wildcard)->assertDontSee($order->order_number);
        }

        $this->assertSame('%50\\%\\_off%', LikePattern::contains('50%_off'));
    }

    public function test_checkout_names_the_chosen_option_of_each_line(): void
    {
        $this->buildBasketFixture('leftover-option');
        $item = $this->makePublishedItem(price: '200');
        $option = app(SaveItemVariantAction::class)->handle($item, VariantData::fromArray([
            'label' => 'Family 5 kg', 'price_rupees' => '900', 'stock_qty' => '5',
        ]));
        $this->addToBasket($option);

        Livewire::actingAs($this->customer)->test(CheckoutPage::class)->assertSeeInOrder([$item->name, 'Family 5 kg', 'Qty 1']);
    }

    public function test_a_pickup_order_is_handed_over_never_dispatched(): void
    {
        $this->buildBasketFixture('leftover-pickup');
        $ready = $this->pickupOrder(OrderStatus::Ready);

        Livewire::actingAs($this->owner)->test(SellerOrder::class, ['id' => $ready->id])
            ->assertSee('Hand over to customer')->assertDontSee('Out for delivery');

        $order = $this->pickupOrder(OrderStatus::Dispatched);
        $screens = [
            [$this->owner, SellerOrder::class, ['id' => $order->id]], [$this->owner, ActiveOrders::class, []],
            [$this->customer, OrderTracking::class, ['id' => $order->id]],
            [$this->anAdmin(), AdminOrder::class, ['id' => $order->id]],
        ];

        foreach ($screens as [$user, $screen, $params]) {
            $html = Livewire::actingAs($user)->test($screen, $params)->assertSee('Handed over')->assertDontSee('On the way to you')->html();
            // The status filter of a list names every stage; the row itself never says Dispatched.
            $this->assertStringNotContainsString('Dispatched', (string) preg_replace('/<option.*?<\/option>/s', '', $html), $screen);
        }

        $csv = $this->csvFrom(Livewire::actingAs($this->anAdmin())->test(OrderList::class)->call('export', 'csv'));
        $this->assertStringContainsString('Handed over', $csv);

        $order->forceFill(['delivery_type' => DeliveryType::Seller->value])->save();
        $this->assertSame('Dispatched', $order->refresh()->statusLabel());
    }

    public function test_the_404_page_is_styled_and_survives_a_lost_database(): void
    {
        $this->get('/no-such-page')->assertNotFound()
            ->assertSee('We could not find that page')->assertSee('assets/customer/tokens.css', false);

        $test = config('database.default');
        config(['database.default' => 'gone', 'cache.default' => 'database', 'session.driver' => 'file',
            'database.connections.gone' => ['driver' => 'sqlite', 'database' => 'Z:/gone/gone.sqlite', 'prefix' => '']]);
        app()->forgetInstance(BusinessSettingRepositoryContract::class);

        $page = $this->get('/still/no/such/page');
        // The test's own rollback needs its connection back, whatever the page did.
        config(['database.default' => $test]);
        $page->assertNotFound()->assertSee('We could not find that page');
    }

    /** Without novalidate the browser's own bubble stops the form before any message is drawn. */
    public function test_registration_shows_a_message_under_each_field(): void
    {
        Livewire::test(LoginRegister::class)->call('setMode', 'register')
            ->assertSeeHtml('<form wire:submit="sendRegisterCode" novalidate>')
            ->set('email', 'not-an-address')->set('phone', '12')
            ->call('sendRegisterCode')
            ->assertSeeInOrder(['Enter a 10-digit mobile number', 'Please enter your full name.',
                'That does not look like a valid email address.', 'Please choose a password.', 'Repeat the password to confirm it.'])
            ->assertDispatched('crud-focus-invalid', field: 'phone')
            ->call('setMode', 'login')->set('via', 'email')->assertSeeHtml('<form wire:submit="sendCode" novalidate>');
    }

    private function pickupOrder(OrderStatus $status): Order
    {
        $order = $this->makeStrangersOrder();
        $order->forceFill([
            'customer_id' => $this->customer->id, 'delivery_type' => DeliveryType::Pickup->value,
            'status' => $status->value, 'placed_at' => now(),
        ])->save();

        return $order;
    }
}
