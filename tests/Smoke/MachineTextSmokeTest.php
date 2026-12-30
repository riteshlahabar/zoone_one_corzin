<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\OrderStatus;
use App\Invoice\GstInvoice;
use App\Livewire\Crud\DataTable;
use App\Mail\LoginOtpMail;
use App\Mail\SellerPasswordResetMail;
use App\Mail\SubscriptionExpiringMail;
use App\Mail\TestMail;
use App\Models\Order;
use App\Models\Payment;
use App\Models\SellerSubscription;
use App\Models\User;
use App\Support\FieldLabel;
use App\Support\SellerHistory\SellerEventDetails;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\View\View;
use Livewire\Livewire;
use Modules\Admin\Category\CategoryLevel;
use Modules\Admin\Category\Livewire\CategoryList;
use Modules\Admin\Seller\Livewire\SellerAccountHistory;
use Tests\Smoke\Concerns\OpensEveryScreen;
use Tests\Smoke\Concerns\ReadsAnExport;
use Tests\TestCase;

/**
 * No screen, export, mail or invoice shows a person machine text such as
 * `pay_after_service`. Every GET screen of the three surfaces is opened by its
 * route, so a new screen is covered the day it is added.
 *
 *   php artisan test --filter=MachineText
 */
final class MachineTextSmokeTest extends TestCase
{
    use OpensEveryScreen, ReadsAnExport, RefreshDatabase;

    /** Shown only before signing in, so read by the guest test. */
    private const SIGN_IN_SCREENS = [
        'admin.login', 'customer.login', 'seller.login', 'seller.password.forgot', 'seller.register',
    ];

    /** Bank form: on to KYC. No-access: an owner goes to the dashboard. Zone: now part of Profile. WhatsApp and email code sign-in: now the Sign in tab. */
    private const REDIRECTS = ['seller.wallet.bank', 'seller.no-access', 'seller.store.zone', 'customer.login.whatsapp', 'customer.login.code'];

    public function test_admin_screens_show_words(): void
    {
        // The not-set-up notice names the two .env keys on purpose, for the owner; read the set-up page so the result does not hang on the local .env.
        config(['services.whatsapp.base_url' => 'https://wa.example.test', 'services.whatsapp.api_key' => 'smoke-key']);
        $this->assertAllOpened('admin.', $this->openAll('admin.', $this->marketplaceAdmin));
        $this->assertOnlyWords();
    }

    public function test_seller_screens_show_words(): void
    {
        $this->assertAllOpened('seller.', [
            ...$this->openAll('seller.', $this->owner),
            ...$this->openAll('seller.', $this->providerOwner),
            ...$this->openAll('seller.table-booking', $this->restaurantOwner),
            ...$this->openAll('seller.lodging', $this->lodgeOwner),
            ...$this->openAll('seller.trader', $this->traderOwner),
            ...$this->openAll('seller.enquiry', $this->traderOwner),
        ]);
        $this->assertOnlyWords();
    }

    /** The panel of a store that is waiting, refused, suspended or inactive. */
    public function test_a_store_that_cannot_trade_reads_words_too(): void
    {
        foreach (range(0, 4) as $index) {
            $this->openAll('seller.', User::query()->where('email', "corner-shop-{$index}@zooneone.test")->firstOrFail());
        }

        $this->assertOnlyWords();
    }

    public function test_customer_screens_show_words(): void
    {
        $this->withSession(['booking_draft' => [$this->service->id => [
            'package_id' => $this->package->id, 'location' => 'at_customer', 'address_id' => $this->home->id,
            'starts_at' => now()->addDay()->setTime(10, 0)->toDateTimeString(),
        ]]]);
        $this->assertAllOpened('customer.', $this->openAll('customer.', $this->customer));
        $this->assertOnlyWords();
    }

    public function test_guest_screens_show_words(): void
    {
        $opened = [...$this->openAll('admin.', null), ...$this->openAll('seller.', null), ...$this->openAll('customer.', null)];

        $this->assertSame([], array_values(array_diff(self::SIGN_IN_SCREENS, $opened)));
        $this->assertOnlyWords();
    }

    public function test_exports_show_words(): void
    {
        $tables = 0;

        foreach (['admin.' => $this->marketplaceAdmin, 'seller.' => $this->owner, 'seller.booking' => $this->providerOwner, 'seller.service' => $this->providerOwner, 'seller.table-booking' => $this->restaurantOwner, 'seller.lodging' => $this->lodgeOwner, 'seller.trader' => $this->traderOwner] as $prefix => $user) {
            foreach ($this->screens($prefix) as $route) {
                $class = $this->componentOf($route);

                if ($class === null || ! is_subclass_of($class, DataTable::class)) {
                    continue;
                }

                $params = $this->openableParams($route, $user);

                if ($params !== null) {
                    $this->read('export '.$route->getName(), $this->csvFrom(Livewire::actingAs($user)->test($class, $params)->call('export', 'csv')));
                    $tables++;
                }
            }
        }

        $this->read('export subcategories', $this->csvFrom(
            Livewire::actingAs($this->marketplaceAdmin)->test(CategoryList::class, ['level' => CategoryLevel::Subcategory])->call('export', 'csv'),
        ));
        $this->read('export store history', $this->csvFrom(
            Livewire::actingAs($this->marketplaceAdmin)->test(SellerAccountHistory::class, ['sellerId' => $this->store->id])->call('export', 'csv'),
        ));
        $this->assertGreaterThan(40, $tables);
        $this->assertOnlyWords();
    }

    public function test_mails_and_the_invoice_show_words(): void
    {
        $mails = [
            new LoginOtpMail('482913', 10), new TestMail('smtp.example.test'), new SellerPasswordResetMail('731204', 10),
            new SubscriptionExpiringMail(SellerSubscription::query()->firstOrFail(), 'Smoke Kitchen', 3),
        ];

        foreach ($mails as $mail) {
            $this->read($mail::class, $mail->envelope()->subject.' '.$this->visibleText($mail->render()));
        }

        // The PDF's page as it is before it becomes a PDF.
        $pages = [];
        Event::listen('composing: invoice.gst', function (View $view) use (&$pages): void {
            $pages[] = $view;
        });
        app(GstInvoice::class)->download(Order::query()->where('status', OrderStatus::Delivered->value)->firstOrFail());
        $this->assertNotEmpty($pages);
        $this->read('invoice', $this->visibleText(view('invoice.gst', $pages[0]->getData())->render()));
        $this->assertOnlyWords();
    }

    public function test_the_words_are_the_right_ones(): void
    {
        $this->assertSame('Business type', FieldLabel::for('business_type'));
        $this->assertSame('Price (₹)', FieldLabel::for('price_rupees'));
        $this->assertSame('default GST rate', FieldLabel::midSentence('Default GST Rate'));
        $this->assertSame('IFSC: SBIN0001234 · Open: Yes → No', SellerEventDetails::describe(['ifsc' => 'SBIN0001234', 'is_open' => ['old' => true, 'new' => false]]));
        $this->assertSame('Delivery type: Seller delivers → Customer pickup', SellerEventDetails::describe(['delivery_type' => ['old' => 'seller', 'new' => 'pickup']]));

        $this->actingAs($this->marketplaceAdmin);
        $this->get(route('admin.booking.index'))->assertSee('Pay after service');
        $this->get(route('admin.order.show', ['id' => Payment::query()->where('gateway', Payment::COD)->value('order_id')]))->assertSee('Cash on delivery');
        // The minimum order was shown struck through, like an old price.
        $this->get(route('customer.offer', ['id' => 1]))->assertSee('<div class="old" style="text-decoration:none">No minimum order</div>', false);
    }

    /** @param  list<string>  $opened */
    private function assertAllOpened(string $prefix, array $opened): void
    {
        $screens = array_map(fn ($route): string => (string) $route->getName(), $this->screens($prefix));

        $this->assertSame([], array_values(array_diff($screens, $opened, self::SIGN_IN_SCREENS, self::REDIRECTS)), 'A screen did not open, so its words were not read.');
    }
}
