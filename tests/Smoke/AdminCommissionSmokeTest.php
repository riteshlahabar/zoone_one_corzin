<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Models\CommissionSlab;
use App\Repositories\Contracts\CommissionRepositoryContract;
use App\Support\IstDate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Admin\Commission\Livewire\CommissionSlabForm;
use Modules\Admin\Commission\Livewire\CommissionSlabList;
use Tests\Smoke\Concerns\BuildsAnOrder;
use Tests\Smoke\Concerns\ReadsAnExport;
use Tests\TestCase;

/**
 * Menu 6 — the commission slab screens.
 *
 * What is worth a test each:
 *
 *   1. The rate survives the round trip as basis points, never a float.
 *   2. A window that closes before it opens is refused on the field.
 *   3. An overlap is reported but not refused — a vertical charges the slab it
 *      defaults to, so overlapping windows cannot misprice an order.
 *   4. An override is never edited here; it is sent to the store that owns it.
 *   5. A slab an order line was charged on cannot be deleted.
 *
 *   php artisan test --testsuite=Smoke
 */
final class AdminCommissionSmokeTest extends TestCase
{
    use BuildsAnOrder;
    use ReadsAnExport;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildOrderFixture('smoke-admin-commission');
        $this->actingAs($this->marketplaceAdmin);
    }

    public function test_the_commission_screens_load(): void
    {
        $this->get(route('admin.commission.index'))->assertOk();
        $this->get(route('admin.commission.create'))->assertOk();
        $this->get(route('admin.commission.edit', ['id' => $this->slab->id]))->assertOk();
    }

    public function test_a_guest_and_a_non_admin_cannot_reach_them(): void
    {
        auth()->logout();
        $this->get(route('admin.commission.index'))->assertRedirect(route('admin.login'));

        $this->actingAs($this->customer)
            ->get(route('admin.commission.index'))
            ->assertForbidden();
    }

    /** A percentage a human typed becomes basis points once, in the DTO. */
    public function test_a_typed_percentage_is_stored_as_basis_points(): void
    {
        Livewire::test(CommissionSlabForm::class)
            ->set('form.name', 'Food launch rate')
            ->set('form.super_category_id', (string) $this->vertical->id)
            ->set('form.rate_percent', '12.5')
            ->set('form.flat_fee_rupees', '5.00')
            ->set('form.effective_from', IstDate::today()->format(IstDate::INPUT_DATE))
            ->set('form.is_active', true)
            ->call('submit')
            ->assertHasNoErrors();

        $slab = CommissionSlab::query()->where('name', 'Food launch rate')->firstOrFail();

        $this->assertSame(1250, (int) $slab->rate_bps);
        $this->assertSame('12.50%', $slab->ratePercent());
        $this->assertSame(500, (int) $slab->flat_fee_paise);
        $this->assertNull($slab->seller_id, 'This screen only ever writes a shared slab.');
    }

    /** The paired-field rule no single-field validator can phrase. */
    public function test_a_window_closing_before_it_opens_is_refused_on_the_end_date(): void
    {
        Livewire::test(CommissionSlabForm::class)
            ->set('form.name', 'Backwards window')
            ->set('form.rate_percent', '10')
            ->set('form.flat_fee_rupees', '0')
            ->set('form.effective_from', '2026-12-31')
            ->set('form.effective_to', '2026-12-01')
            ->call('submit')
            ->assertHasErrors('form.effective_to')
            ->assertDispatched('crud-focus-invalid', field: 'effective_to');

        $this->assertDatabaseMissing('commission_slabs', ['name' => 'Backwards window']);
    }

    /**
     * The overlap is informational. It is also the case the repository used to
     * miss entirely: the seeded platform slab has a null vertical, and
     * `super_category_id = null` matches no row.
     */
    public function test_an_overlapping_window_is_reported_and_still_saves(): void
    {
        $platformWide = CommissionSlab::query()->create([
            'name' => 'Platform wide',
            'super_category_id' => null,
            'rate_bps' => 800,
            'effective_from' => IstDate::today()->subMonth(),
            'is_active' => true,
        ]);

        $screen = Livewire::test(CommissionSlabForm::class)
            ->set('form.name', 'Second platform slab')
            ->set('form.super_category_id', '')
            ->set('form.rate_percent', '9')
            ->set('form.flat_fee_rupees', '0')
            ->set('form.effective_from', IstDate::today()->format(IstDate::INPUT_DATE));

        $this->assertTrue(
            $screen->instance()->overlaps()->contains('id', $platformWide->id),
            'A platform-wide slab must be found by the overlap check.',
        );

        $screen->call('submit')->assertHasNoErrors();

        $this->assertDatabaseHas('commission_slabs', ['name' => 'Second platform slab']);
    }

    /** Opening an override here redirects rather than drawing a form that cannot save. */
    public function test_an_override_is_sent_to_the_store_that_owns_it(): void
    {
        $override = CommissionSlab::query()->create([
            'name' => 'Smoke Kitchen override',
            'super_category_id' => $this->vertical->id,
            'seller_id' => $this->store->id,
            'rate_bps' => 700,
            'effective_from' => IstDate::today(),
            'is_active' => true,
        ]);

        Livewire::test(CommissionSlabForm::class, ['id' => $override->id])
            ->assertRedirect(route('admin.seller.commission', ['id' => $this->store->id]));

        Livewire::test(CommissionSlabList::class)
            ->call('rowAction', 'edit', $override->id)
            ->assertRedirect(route('admin.seller.commission', ['id' => $this->store->id]));
    }

    /**
     * The guard that keeps a payout statement able to name the rate it used.
     * Both foreign keys onto a slab are nullOnDelete, so the database would
     * accept this delete quietly — the refusal has to come from the Action.
     */
    public function test_a_slab_an_order_was_charged_on_cannot_be_deleted(): void
    {
        $this->makePlacedOrder([[$this->makePublishedItem(), 1]]);

        $this->assertArrayHasKey(
            'order line charged on it',
            app(CommissionRepositoryContract::class)->references($this->slab),
        );

        // The screen reports the refusal rather than letting it 500, so the row
        // is still there after the button has been pressed.
        Livewire::test(CommissionSlabList::class)
            ->call('rowAction', 'delete', $this->slab->id)
            ->assertOk();

        $this->assertDatabaseHas('commission_slabs', ['id' => $this->slab->id]);
    }

    /** A free slab deletes, so the guard above is proving the reference and not the button. */
    public function test_a_slab_nothing_references_is_deleted(): void
    {
        $spare = CommissionSlab::query()->create([
            'name' => 'Unused slab',
            'rate_bps' => 500,
            'effective_from' => IstDate::today(),
            'is_active' => true,
        ]);

        Livewire::test(CommissionSlabList::class)
            ->call('rowAction', 'delete', $spare->id);

        $this->assertDatabaseMissing('commission_slabs', ['id' => $spare->id]);
    }

    /** The Kind filter is the only way to separate shared rows from overrides. */
    public function test_the_kind_filter_separates_overrides_from_shared_slabs(): void
    {
        CommissionSlab::query()->create([
            'name' => 'Kitchen override',
            'super_category_id' => $this->vertical->id,
            'seller_id' => $this->store->id,
            'rate_bps' => 700,
            'effective_from' => IstDate::today(),
            'is_active' => true,
        ]);

        Livewire::test(CommissionSlabList::class)
            ->set('filters', ['scope' => 'override'])
            ->assertSee('Kitchen override')
            ->assertDontSee($this->slab->name)
            ->set('filters', ['scope' => 'shared'])
            ->assertSee($this->slab->name)
            ->assertDontSee('Kitchen override');
    }

    /** A rate reads as a percentage on screen and in the file, never as 1250. */
    public function test_the_export_writes_the_rate_as_a_percentage(): void
    {
        $csv = $this->csvFrom(Livewire::test(CommissionSlabList::class)->call('export', 'csv'));

        $this->assertStringContainsString('Rate', $csv);
        $this->assertStringContainsString($this->slab->ratePercent(), $csv);
        $this->assertStringNotContainsString((string) $this->slab->rate_bps, $csv);
    }
}
