<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Models\BusinessSetting;
use App\Payment\OnlinePayments;
use App\Repositories\Contracts\BusinessSettingRepositoryContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Smoke\Concerns\OpensEveryScreen;
use Tests\TestCase;

/**
 * A renamed business is renamed on every customer page and on the vendor
 * sign-in pages: the name comes from Business settings, never from the page.
 * Every GET screen is opened by its route, so a new one is covered at once.
 *
 *   php artisan test --filter=BusinessNameOnCustomerPages
 */
final class BusinessNameOnCustomerPagesSmokeTest extends TestCase
{
    use OpensEveryScreen, RefreshDatabase;

    private const NAME = 'Pune <b>Bazaar</b>';

    private const VENDOR_SIGN_IN = ['seller.login', 'seller.password.forgot', 'seller.register'];

    public function test_signed_in_pages_use_the_business_name(): void
    {
        $this->rename();
        $this->assertNotEmpty($this->openAll('customer.', $this->customer));
        $this->assertNoOldName();
    }

    public function test_guest_and_vendor_sign_in_pages_use_the_business_name(): void
    {
        $this->rename();
        $this->openAll('customer.', null);

        foreach (self::VENDOR_SIGN_IN as $name) {
            $page = $this->get(route($name))->assertOk()->assertSee(self::NAME)->assertDontSee(self::NAME, false);
            $this->readPage($name, (string) $page->getContent());
        }

        $this->assertNoOldName();
    }

    public function test_titles_and_the_payment_popup_carry_the_name_once(): void
    {
        $this->rename();

        $this->get(route('customer.home'))->assertSee('<title>'.e(self::NAME).' — Discover Offers. Shop Smart.</title>', false);
        $this->get(route('customer.stores'))->assertSee('<title>Local Stores | '.e(self::NAME).'</title>', false);
        $this->assertSame(self::NAME, app(OnlinePayments::class)->checkoutOptions('order_1', 100, 'Order')['name']);
    }

    private function rename(): void
    {
        $row = BusinessSetting::query()->first() ?? new BusinessSetting(BusinessSetting::DEFAULTS);
        $row->fill(['business_name' => self::NAME])->save();
        app(BusinessSettingRepositoryContract::class)->forget();
    }

    /** Collects the old name instead of machine text. */
    private function readPage(string $screen, string $html): void
    {
        preg_match_all('/.{0,40}zoone ?one(?!\.\w).{0,25}/iu', $this->visibleText($html), $matches);
        $this->found = array_merge_recursive($this->found, array_filter([$screen => $matches[0]]));
    }

    private function assertNoOldName(): void
    {
        $this->assertSame([], $this->found, 'A page still has the old name written into it.');
    }
}
