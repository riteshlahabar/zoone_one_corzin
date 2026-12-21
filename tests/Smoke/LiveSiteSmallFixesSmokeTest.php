<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Subscription\RequestSubscriptionAction;
use App\Enums\DeliveryType;
use App\Enums\SellerDocumentType;
use App\Enums\SellerStatus;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Seller\Account\AccountKycStatus;
use Modules\Seller\Auth\Livewire\ApprovalSteps;
use Modules\Seller\Marketing\Livewire\CouponForm;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\Smoke\Concerns\MakesPlanCoupons;
use Tests\TestCase;

/**
 * Small faults found while using the live site: unreadable or doubled
 * messages, missing required marks, and texts that were not true.
 *
 *   php artisan test tests/Smoke --filter=LiveSiteSmallFixesSmokeTest
 */
final class LiveSiteSmallFixesSmokeTest extends TestCase
{
    use BuildsACustomerBasket, MakesPlanCoupons, RefreshDatabase;

    private const MARK = '<span class="text-danger">*</span>';

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('live-fixes');
    }

    /** The banner's white `.f-light` rule must lose inside the white box. */
    public function test_the_waiting_payment_box_has_dark_text(): void
    {
        app(RequestSubscriptionAction::class)->handle($this->store, $this->plan(), 'UTR123456', $this->owner);

        $this->actingAs($this->owner)->get(route('seller.subscription.index'))->assertOk()
            ->assertSee('Awaiting payment check')->assertSee('Ref UTR123456')
            ->assertSee('.zo-subs-hero .zo-subs-pending :is(p,label){color:#2c323f!important}', false);
    }

    public function test_the_coupon_form_marks_the_fields_its_type_requires(): void
    {
        $form = Livewire::actingAs($this->owner)->test(CouponForm::class)->assertSeeHtml('wire:model.live="form.type"');
        $this->assertSame([true, true, false], $this->markedOffers($form->html()));

        $form->set('form.type', 'flat');
        $this->assertSame([false, false, true], $this->markedOffers($form->html()));
    }

    public function test_the_support_form_marks_subject_and_details(): void
    {
        $this->actingAs($this->owner)->get(route('seller.support'))->assertOk()
            ->assertSee('Subject '.self::MARK, false)->assertSee('Details '.self::MARK, false);
    }

    public function test_add_store_before_approval_shows_the_kyc_message_once(): void
    {
        $this->setAccountStatus(SellerStatus::Pending);
        $message = app(AccountKycStatus::class)->message(AccountKycStatus::UNDER_REVIEW);

        $page = $this->actingAs($this->owner)->followingRedirects()->get(route('seller.stores.create'))
            ->assertOk()->assertSee('data-kyc-message', false);

        $this->assertSame(1, substr_count(strip_tags($page->getContent()), $message));
    }

    public function test_empty_booking_questions_name_the_screens_admins_have(): void
    {
        $this->assertSame(0, Category::query()->where('business_type', 'service')->count());

        $this->actingAs($this->marketplaceAdmin)->get(route('admin.booking-question.index'))->assertOk()
            ->assertSee('In Marketplace Categories, add an active category with the Business type “Service”.')
            ->assertDontSee('super category')->assertDontSee('display mode');
    }

    /** @return array<string, array{DeliveryType, int, string}> */
    public static function deliveries(): array
    {
        return [
            'free' => [DeliveryType::Seller, 0, 'Free Delivery'],
            'free, or pickup' => [DeliveryType::Both, 0, 'Free Delivery · Self Pickup available'],
            'with a fee' => [DeliveryType::Seller, 3000, 'Delivery ₹30.00'],
            'pickup only, no fee' => [DeliveryType::Pickup, 0, 'Self Pickup'],
            'pickup only, old fee kept' => [DeliveryType::Pickup, 3000, 'Self Pickup'],
        ];
    }

    #[DataProvider('deliveries')]
    public function test_the_product_page_tells_the_true_delivery_cost(DeliveryType $type, int $feePaise, string $note): void
    {
        $this->store->update(['delivery_type' => $type->value, 'delivery_fee_paise' => $feePaise]);

        $html = (string) $this->get($this->makePublishedItem('Ghee')->publicUrl())->assertOk()->getContent();

        $this->assertSame(1, preg_match('/<div class="tax-note">(.*?)<\/div>/s', $html, $found));
        $this->assertSame('Inclusive of all taxes &middot; '.$note, trim((string) preg_replace('/\s+/', ' ', strip_tags($found[1]))));
    }

    /** @return array<string, array{SellerStatus, ?string, list<string>}> account status, what happens to one paper, the four steps */
    public static function standings(): array
    {
        [$done, $current, $todo, $blocked] = [ApprovalSteps::DONE, ApprovalSteps::CURRENT, ApprovalSteps::TODO, ApprovalSteps::BLOCKED];

        return [
            'approved' => [SellerStatus::Approved, null, [$done, $done, $done, $done]],
            'approved, paper checked again' => [SellerStatus::Approved, 'unverify', [$done, $done, $current, $todo]],
            'approved, paper deleted' => [SellerStatus::Approved, 'delete', [$done, $current, $todo, $todo]],
            'pending, papers in' => [SellerStatus::Pending, null, [$done, $done, $current, $todo]],
            'pending, paper missing' => [SellerStatus::Pending, 'delete', [$done, $current, $todo, $todo]],
            'rejected' => [SellerStatus::Rejected, null, [$done, $done, $blocked, $todo]],
            'suspended' => [SellerStatus::Suspended, null, [$done, $done, $blocked, $todo]],
            'inactive' => [SellerStatus::Inactive, null, [$done, $done, $blocked, $todo]],
        ];
    }

    /** @param  list<string>  $expected */
    #[DataProvider('standings')]
    public function test_the_account_status_steps_follow_the_decision(SellerStatus $status, ?string $paperChange, array $expected): void
    {
        $paper = $this->store->documents()->where('type', SellerDocumentType::BankProof->value)->sole();
        match ($paperChange) {
            'delete' => $paper->delete(),
            'unverify' => $paper->forceFill(['verified_at' => null])->save(),
            null => null,
        };
        $this->setAccountStatus($status);

        $html = (string) $this->actingAs($this->owner)->get(route('seller.status'))->assertOk()->getContent();

        preg_match_all('/data-step="(\w+)"/', $html, $steps);
        $this->assertSame($expected, $steps[1]);
    }

    private function setAccountStatus(SellerStatus $status): void
    {
        $this->store->account->forceFill(['status' => $status->value])->save();
    }

    /** @return list<bool> whether percent off, max discount and flat amount off carry the asterisk */
    private function markedOffers(string $html): array
    {
        return array_map(function (string $key) use ($html): bool {
            $this->assertSame(1, preg_match('/<label[^>]*for="field-'.$key.'".*?<\/label>/s', $html, $label));

            return str_contains($label[0], 'text-danger');
        }, ['percent_off', 'max_discount_rupees', 'flat_off_rupees']);
    }
}
