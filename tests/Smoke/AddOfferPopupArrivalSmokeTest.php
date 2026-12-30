<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Seller\CreateStoreAction;
use App\Actions\Seller\Data\StoreData;
use App\Actions\Seller\DecideSellerAccountAction;
use App\Enums\SellerDocumentType;
use App\Enums\SellerStatus;
use App\Models\Seller;
use App\Models\SellerAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Seller\Marketing\Livewire\AddOfferPopup;
use Tests\Smoke\Concerns\DrivesSellerEmailSignIn;
use Tests\Smoke\Concerns\MakesAnAdmin;
use Tests\Smoke\Concerns\OpensAStore;
use Tests\TestCase;

/**
 * How a seller comes to the "Add your first offer" popup: from a registration,
 * once the store panel opens, and from each sign-in.
 *
 *   php artisan test --testsuite=Smoke --filter=AddOfferPopupArrivalSmokeTest
 */
final class AddOfferPopupArrivalSmokeTest extends TestCase
{
    use DrivesSellerEmailSignIn, MakesAnAdmin, OpensAStore, RefreshDatabase;

    private const DUE = 'data-offer-due';

    protected function setUp(): void
    {
        parent::setUp();

        // The app mails after the response; run it inline.
        $this->withoutDefer();
        Mail::fake();
        $this->seedAVerticalAndAPincode();
    }

    public function test_a_new_seller_gets_it_when_the_store_panel_opens(): void
    {
        $this->register();
        $account = SellerAccount::query()->sole();

        // Waiting for approval, no coupon can be added yet: nothing to ask for.
        foreach (['seller.status', 'seller.kyc', 'seller.stores.index'] as $page) {
            $this->get(route($page))->assertOk()->assertDontSee(self::DUE, false);
        }
        $this->get(route('seller.dashboard'))->assertRedirect(route('seller.status'));
        $this->get(route('seller.coupon.create'))->assertRedirect(route('seller.status'));

        // Approved, without a store yet.
        $this->approve($account);
        $this->get(route('seller.dashboard'))->assertRedirect(route('seller.stores.index'));

        $store = $this->openStoreOf($account);
        $this->get(route('seller.stores.index'))->assertOk()->assertSee(self::DUE, false);

        // My Stores also opens for a store ZooneOne stopped, which cannot add an offer.
        $store->forceFill(['status' => SellerStatus::Suspended])->save();
        $this->get(route('seller.stores.index'))->assertOk()->assertDontSee(self::DUE, false);
        $store->forceFill(['status' => SellerStatus::Approved])->save();

        $this->dashboard()->assertSee(self::DUE, false);
        $this->showIt($store)->assertSee('Add your first offer for Sharma Dairy')
            ->call('addOffer')->assertRedirect(route('seller.coupon.create'));
        $this->get(route('seller.coupon.create'))->assertOk();
    }

    public function test_each_sign_in_shows_it_once(): void
    {
        $this->register();
        $account = SellerAccount::query()->sole();
        $this->approve($account);
        $store = $this->openStoreOf($account);

        // Twice on one day: there is no limit for the day.
        foreach (range(1, 2) as $time) {
            $this->signIn();
            $this->dashboard()->assertSee(self::DUE, false);
            $this->showIt($store)->assertSet('open', true);
            $this->dashboard()->assertDontSee(self::DUE, false);
            $this->travel(1)->hours();
        }

        // Still signed in the next day.
        $this->travel(1)->days();
        $this->dashboard()->assertDontSee(self::DUE, false);
    }

    private function signIn(): void
    {
        auth()->logout();
        session()->flush();
        $this->get(route('seller.dashboard'))->assertRedirect(route('seller.login'));
        $this->signInByEmail('anil@example.com')->assertHasNoErrors()->assertRedirect(route('seller.dashboard'));
    }

    private function showIt(Seller $store): Testable
    {
        return Livewire::test(AddOfferPopup::class, ['storeId' => (int) $store->id])->call('showDue');
    }

    private function dashboard(): TestResponse
    {
        return $this->get(route('seller.dashboard'))->assertOk();
    }

    private function approve(SellerAccount $account): void
    {
        foreach (SellerDocumentType::required() as $type) {
            $account->documents()->create([
                'type' => $type->value, 'original_name' => $type->value.'.pdf', 'path' => 'kyc/'.$type->value.'.pdf',
                'mime' => 'application/pdf', 'size_bytes' => 10,
            ])->forceFill(['verified_at' => now()])->save();
        }

        app(DecideSellerAccountAction::class)->approve($account, $this->anAdmin());
    }

    private function openStoreOf(SellerAccount $account): Seller
    {
        return app(CreateStoreAction::class)->handle($account->refresh(), StoreData::fromArray([
            'business_type' => 'product', 'category_id' => $this->registrationCategory->id, 'store_name' => 'Sharma Dairy',
            'phone' => '9876543210', 'address_line' => '12 Shivaji Road', 'city' => 'Pune', 'state' => 'Maharashtra', 'pincode' => '411001',
        ]));
    }
}
