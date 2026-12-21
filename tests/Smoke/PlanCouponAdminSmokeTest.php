<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Livewire\Crud\ExportHandler;
use App\Models\SubscriptionCoupon;
use App\Support\IstDate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Modules\Admin\Subscription\Livewire\PlanCouponForm;
use Modules\Admin\Subscription\Livewire\PlanCouponList;
use Modules\Admin\Subscription\Livewire\PlanCouponUses;
use Tests\Smoke\Concerns\BuildsASellerCatalog;
use Tests\Smoke\Concerns\MakesPlanCoupons;
use Tests\Smoke\Concerns\ReadsAnExport;
use Tests\TestCase;

/**
 * The admin's plan coupon screens: list, form, switch, delete, import, export
 * and who used it.
 *
 *   php artisan test --filter=PlanCouponAdminSmokeTest
 */
final class PlanCouponAdminSmokeTest extends TestCase
{
    use BuildsASellerCatalog, MakesPlanCoupons, ReadsAnExport, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildOrderFixture('smoke-plan-coupon-admin');
        $this->payOnline();
        $this->actingAs($this->marketplaceAdmin);
    }

    public function test_the_screens_are_for_admins_only(): void
    {
        $id = ['id' => $this->planCoupon()->id];
        $urls = [
            route('admin.subscription.coupon.index'), route('admin.subscription.coupon.create'),
            route('admin.subscription.coupon.edit', $id), route('admin.subscription.coupon.uses', $id),
        ];

        foreach ($urls as $url) {
            $this->get($url)->assertOk()->assertSee('Plan Coupons')->assertSee('Store Coupons');
        }

        $this->get(route('admin.subscription.coupon.edit', ['id' => 999]))->assertNotFound();
        $this->get(route('admin.subscription.coupon.uses', ['id' => 999]))->assertNotFound();

        foreach ($urls as $url) {
            $this->actingAs($this->owner)->get($url)->assertForbidden();
            $this->actingAs($this->customer)->get($url)->assertForbidden();
            auth()->logout();
            $this->get($url)->assertRedirect(route('admin.login'));
        }
    }

    public function test_each_field_has_its_own_message_and_the_first_is_focused(): void
    {
        Livewire::test(PlanCouponForm::class)->set('form.per_seller_limit', '')->call('submit')
            ->assertHasErrors(['form.code' => 'required', 'form.title' => 'required', 'form.percent_off' => 'required_if', 'form.per_seller_limit' => 'required'])
            ->assertSee('Enter the code sellers will type')->assertSee('Enter the percentage off, from 1 to 100.')
            ->assertDispatched('crud-focus-invalid', field: 'code');

        Livewire::test(PlanCouponForm::class)
            ->set('form.code', 'A B')->set('form.title', 'Offer')->set('form.type', 'flat')->set('form.flat_off_rupees', '10.005')
            ->set('form.plan_scope', 'chosen')->set('form.starts_on', '2026-12-20')->set('form.ends_on', '2026-12-19')->set('form.usage_limit', '0')
            ->call('submit')
            ->assertHasErrors(['form.code' => 'regex', 'form.flat_off_rupees' => 'decimal', 'form.plan_ids' => 'required', 'form.ends_on' => 'after_or_equal', 'form.usage_limit' => 'min'])
            ->assertHasNoErrors(['form.percent_off']);

        Livewire::test(PlanCouponForm::class)
            ->set('form.code', 'PLAN101')->set('form.title', 'Offer')->set('form.percent_off', '101')->set('form.ends_on', '2027-01-01')
            ->call('submit')->assertHasErrors(['form.percent_off' => 'between'])->assertHasNoErrors('form.ends_on');
    }

    public function test_a_coupon_is_created_edited_and_unique(): void
    {
        $plan = $this->plan();

        Livewire::test(PlanCouponForm::class)
            ->assertSee('Percentage off')->assertDontSee('Amount off')
            ->set('form.code', 'plan50')->set('form.title', 'Half price')->set('form.percent_off', '50')->set('form.max_discount_rupees', '250.50')
            ->set('form.plan_scope', 'chosen')->set('form.plan_ids', [(string) $plan->id])
            ->set('form.starts_on', '2026-12-16')->set('form.ends_on', '2026-12-31')->set('form.usage_limit', '100')
            ->call('submit')->assertHasNoErrors()->assertRedirect(route('admin.subscription.coupon.index'));

        $coupon = SubscriptionCoupon::query()->sole();
        $this->assertSame(['PLAN50', 25050, 1, 100, false], [$coupon->code, $coupon->max_discount_paise, $coupon->per_seller_limit, $coupon->usage_limit, $coupon->applies_to_all_plans]);
        $this->assertSame('16/12/2026 to 31/12/2026', IstDate::date($coupon->starts_on).' to '.IstDate::date($coupon->ends_on));
        $this->assertSame([$plan->id], $coupon->plans->pluck('id')->all());

        Livewire::test(PlanCouponForm::class)->set('form.code', 'Plan50')->set('form.title', 'Again')->set('form.percent_off', '5')
            ->call('submit')->assertHasErrors(['form.code' => 'unique']);

        // To a flat amount for every plan: the percentage and the chosen plans are dropped.
        Livewire::test(PlanCouponForm::class, ['id' => $coupon->id])
            ->assertSet('form.starts_on', '2026-12-16')->assertSet('form.max_discount_rupees', '250.50')
            ->set('form.type', 'flat')->assertSee('Amount off')->assertDontSee('Percentage off')
            ->set('form.flat_off_rupees', '200')->set('form.plan_scope', 'all')->call('submit')->assertHasNoErrors();

        $coupon->refresh();
        $this->assertSame([null, null, 20000, true, 0], [$coupon->percent_off, $coupon->max_discount_paise, $coupon->flat_off_paise, $coupon->applies_to_all_plans, $coupon->plans()->count()]);
    }

    public function test_search_filters_switch_and_delete(): void
    {
        $half = $this->planCoupon();
        $flat = $this->planCoupon(['code' => 'FLAT200', 'title' => 'Flat offer', 'type' => 'flat', 'percent_off' => null, 'flat_off_paise' => 20000, 'ends_on' => IstDate::today()->subDay()]);
        $this->planCoupon(['code' => 'LATER10', 'title' => 'Next month', 'starts_on' => IstDate::today()->addMonth()]);

        $list = Livewire::test(PlanCouponList::class)->assertSee('50% off')->assertSee('₹200.00 off')->assertSee('All plans');
        $codes = fn (): array => $list->viewData('rows')->pluck('code')->sort()->values()->all();

        $list->set('search', 'flat');
        $this->assertSame(['FLAT200'], $codes());
        $list->set('search', '')->set('filters.period', 'open');
        $this->assertSame(['PLAN50'], $codes());
        $list->set('filters.period', 'later');
        $this->assertSame(['LATER10'], $codes());
        $list->set('filters.period', 'ended');
        $this->assertSame(['FLAT200'], $codes());
        $list->set('filters', ['type' => 'flat']);
        $this->assertSame(['FLAT200'], $codes());
        $list->call('clearFilters');

        foreach (['code', 'type', 'starts_on', 'ends_on', 'uses_count', 'usage_limit', 'per_seller_limit', 'is_active'] as $column) {
            $list->call('sortBy', $column)->assertOk();
        }

        $list->call('rowAction', 'deactivate', $half->id)->assertSee('PLAN50 is deactivated.');
        $this->assertFalse($half->refresh()->is_active);
        $list->call('rowAction', 'activate', $half->id);
        $this->assertTrue($half->refresh()->is_active);
        $list->call('rowAction', 'delete', $flat->id)->assertSee('FLAT200 was deleted.');
        $this->assertNull(SubscriptionCoupon::query()->find($flat->id));
    }

    public function test_a_used_coupon_is_kept_and_shows_who_used_it(): void
    {
        $coupon = $this->planCoupon();
        $other = $this->planCoupon(['code' => 'OTHER10']);

        $this->applied($this->owner, $this->plan())->call('subscribe');
        $this->actingAs($this->marketplaceAdmin);
        // Someone is paying with it right now.
        Livewire::test(PlanCouponList::class)->call('rowAction', 'delete', $coupon->id)->assertSee('still has 1 unpaid request');

        $this->payFor($this->owner, $this->latestRequest($this->store));
        $this->actingAs($this->marketplaceAdmin);
        Livewire::test(PlanCouponList::class)->call('rowAction', 'delete', $coupon->id)->assertSee('still has 1 use. Deactivate it instead.');
        $this->assertNotNull($coupon->fresh());

        $uses = Livewire::test(PlanCouponUses::class, ['id' => $coupon->id])
            ->assertSee('Smoke Kitchen')->assertSee('Growth')->assertSee('₹999.00')->assertSee('₹499.50')->assertSee(IstDate::date(IstDate::today()));
        foreach (['coupon_used_at', 'plan_name', 'coupon_discount_paise', 'price_paise', 'state'] as $column) {
            $uses->call('sortBy', $column)->assertOk();
        }
        $this->assertStringContainsString('"Smoke Kitchen",Growth,₹999.00,₹499.50,₹499.50', $this->csvFrom($uses->call('export', 'csv')));

        Livewire::test(PlanCouponUses::class, ['id' => $other->id])->assertSee('No seller has paid with this coupon yet.');
    }

    public function test_import_writes_every_row_or_none_and_export_is_safe(): void
    {
        $plan = $this->plan();
        $this->planCoupon();
        $header = 'code,title,type,percent_off,max_discount_rupees,flat_off_rupees,plans,starts_on,ends_on,usage_limit,per_seller_limit,is_active';
        $import = fn (string $rows) => Livewire::test(PlanCouponList::class)->call('openImport')
            ->set('importFile', UploadedFile::fake()->createWithContent('plan-coupons.csv', "{$header}\n{$rows}"))->call('import');

        $bad = $import("NEW10,Ten off,percent,10,,,,,,,1,yes\nBAD,Bad,percent,500,,,No Such Plan,31-12-2026,01-12-2026,,1,yes\n");
        $this->assertSame(['code', 'ends_on', 'percent_off', 'plans'], collect($bad->get('importErrors'))->pluck('field')->sort()->values()->all());
        $this->assertSame(1, SubscriptionCoupon::query()->count());

        $import("plan50,=1+1,percent,20,100,,growth,16-12-2026,,,2,no\nFLAT99,Flat,flat,,,99.50,,,,5,1,\n")->assertSet('importErrors', []);
        $updated = SubscriptionCoupon::query()->where('code', 'PLAN50')->sole();
        $this->assertSame([20, 10000, 2, false, [$plan->id]], [$updated->percent_off, $updated->max_discount_paise, $updated->per_seller_limit, $updated->is_active, $updated->plans->pluck('id')->all()]);
        $flat = SubscriptionCoupon::query()->where('code', 'FLAT99')->sole();
        $this->assertSame([9950, true, true, 5], [$flat->flat_off_paise, $flat->applies_to_all_plans, $flat->is_active, $flat->usage_limit]);

        // A title that looks like a formula is written as text, and shown escaped.
        $flat->update(['title' => '<b>x</b>']);
        $list = Livewire::test(PlanCouponList::class)->assertDontSeeHtml('<b>x</b>');
        $csv = $this->csvFrom($list->call('export', 'csv'));
        $this->assertStringNotContainsString(',=1+1', $csv);
        $this->assertStringContainsString('16/12/2026', $csv);

        foreach (ExportHandler::FORMATS as $format) {
            $this->assertNotNull(Livewire::test(PlanCouponList::class)->call('export', $format)->effects['download'] ?? null);
        }
    }
}
