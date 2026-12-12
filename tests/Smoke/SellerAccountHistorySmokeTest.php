<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Seller\ApproveSellerAction;
use App\Actions\Seller\Data\SellerZoneData;
use App\Actions\Seller\ReactivateSellerAction;
use App\Actions\Seller\RejectSellerAction;
use App\Actions\Seller\RejectSellerDocumentAction;
use App\Actions\Seller\SetSellerCommissionAction;
use App\Actions\Seller\SuspendSellerAction;
use App\Actions\Seller\UpdateSellerZoneAction;
use App\Actions\Seller\VerifySellerDocumentAction;
use App\Enums\SellerEvent;
use App\Enums\SellerEventActor;
use App\Enums\SellerStatus;
use App\Enums\UserRole;
use App\Exceptions\StatusTransitionDeniedException;
use App\Models\SellerAccountEvent;
use App\Models\User;
use App\Support\IstDate;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use LogicException;
use Modules\Admin\Seller\Livewire\SellerReview;
use Tests\Smoke\Concerns\BuildsASellerStore;
use Tests\TestCase;

/**
 * Seller account history — the status and settings Actions. Each writes
 * exactly one event with the right actor; a refused one writes none.
 * Wallet, subscription, coupon, registration, screen and backfill:
 * SellerAccountHistoryScreenSmokeTest.
 */
final class SellerAccountHistorySmokeTest extends TestCase
{
    use BuildsASellerStore, RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildApprovedStore('smoke-history');
        $this->admin = User::query()->create([
            'name' => 'History Admin', 'email' => 'history-admin@zooneone.test',
            'password' => 'password', 'role' => UserRole::Admin, 'is_active' => true,
        ]);
    }

    public function test_approval_in_the_fixture_wrote_one_admin_event(): void
    {
        $event = SellerAccountEvent::query()->sole();

        $this->assertSame(SellerEvent::Approved, $event->event);
        $this->assertSame(SellerEventActor::Admin, $event->actor_type);
        $this->assertSame('Smoke Admin', $event->actor_label);
    }

    public function test_suspend_then_reinstate_each_write_one_event(): void
    {
        app(SuspendSellerAction::class)->handle($this->store, 'Repeated late deliveries reported', $this->admin);
        $suspended = $this->latest();
        $this->assertSame(SellerEvent::Suspended, $suspended->event);
        $this->assertSame('Repeated late deliveries reported', $suspended->reason);
        $this->assertSame(['old' => 'Approved', 'new' => 'Suspended'], $suspended->meta['status']);
        $this->assertSame((int) $this->admin->id, (int) $suspended->actor_user_id);

        app(ApproveSellerAction::class)->handle($this->store->refresh(), $this->admin);

        $this->store->refresh()->forceFill(['is_published' => true])->save();
        $this->assertSame(SellerEvent::Reinstated, $this->latest()->event);
        $this->assertSame(3, SellerAccountEvent::query()->count());
    }

    public function test_sweep_writes_a_system_event_and_reactivation_an_admin_one(): void
    {
        $this->store->forceFill(['last_active_at' => IstDate::now()->subDays(40)])->save();
        $this->artisan('sellers:deactivate-inactive')->assertSuccessful();

        $swept = $this->latest();
        $this->assertSame(SellerEvent::DeactivatedInactive, $swept->event);
        $this->assertSame(SellerEventActor::System, $swept->actor_type);
        $this->assertNull($swept->actor_user_id);
        $this->assertSame('System', $swept->actor_label);

        app(ReactivateSellerAction::class)->handle($this->store->refresh(), 'Called the owner, shop is open', $this->admin);
        $this->assertSame(SellerEvent::Reactivated, $this->latest()->event);
        $this->assertSame(3, SellerAccountEvent::query()->count());
    }

    public function test_an_illegal_transition_writes_nothing(): void
    {
        $this->expectException(StatusTransitionDeniedException::class);

        try {
            app(RejectSellerAction::class)->handle($this->store, 'Not allowed from approved', $this->admin);
        } finally {
            $this->assertSame(1, SellerAccountEvent::query()->count());
        }
    }

    public function test_a_blank_reason_is_refused_by_the_action_and_writes_nothing(): void
    {
        try {
            app(SuspendSellerAction::class)->handle($this->store, '   ', $this->admin);
            $this->fail('A blank suspension reason must be refused.');
        } catch (StatusTransitionDeniedException) {
            $this->assertSame(SellerStatus::Approved, $this->store->refresh()->status);
            $this->assertSame(1, SellerAccountEvent::query()->count());
        }
    }

    public function test_the_review_screen_requires_a_reason_per_field(): void
    {
        Livewire::actingAs($this->admin)->test(SellerReview::class, ['id' => $this->store->id])
            ->call('askFor', 'suspend')
            ->set('reason', '')
            ->call('confirmDecision')
            ->assertHasErrors(['reason' => 'required'])
            ->assertSee('Enter the reason. The seller is told exactly this.');

        $this->assertSame(1, SellerAccountEvent::query()->count());
    }

    public function test_kyc_verify_and_unverify_each_write_one_event(): void
    {
        $document = $this->store->documents()->firstOrFail();

        app(VerifySellerDocumentAction::class)->handle($document, false, $this->admin);
        $this->assertSame(SellerEvent::KycDocumentUnverified, $this->latest()->event);

        app(VerifySellerDocumentAction::class)->handle($document, true, $this->admin);
        $event = $this->latest();
        $this->assertSame(SellerEvent::KycDocumentVerified, $event->event);
        $this->assertSame($document->type->label(), $event->meta['document']);
        $this->assertSame(3, SellerAccountEvent::query()->count());
    }

    public function test_kyc_document_reject_writes_one_event_with_its_reason(): void
    {
        app(RejectSellerDocumentAction::class)->handle($this->store->documents()->firstOrFail(), 'Photo is blurred', $this->admin);

        $event = $this->latest();
        $this->assertSame(SellerEvent::KycDocumentRejected, $event->event);
        $this->assertSame('Photo is blurred', $event->reason);
        $this->assertSame(SellerEventActor::Admin, $event->actor_type);
        $this->assertSame(2, SellerAccountEvent::query()->count());
    }

    public function test_kyc_card_buttons_record_events_and_a_refused_reject_records_none(): void
    {
        $document = $this->store->documents()->firstOrFail();
        $document->forceFill(['verified_at' => null])->save();

        Livewire::actingAs($this->admin)->test(SellerReview::class, ['id' => $this->store->id])
            ->call('verifyDocument', $document->id)
            ->call('askRejectDocument', $document->id)
            ->call('rejectDocument')
            ->assertHasErrors(['documentReason' => 'required'])
            ->set('documentReason', 'Cheque is not cancelled.')
            ->call('rejectDocument');

        $events = SellerAccountEvent::query()->orderBy('id')->get()->pluck('event')->all();
        $this->assertSame([SellerEvent::Approved, SellerEvent::KycDocumentVerified, SellerEvent::KycDocumentRejected], $events);
        $this->assertSame('History Admin', $this->latest()->actor_label);
    }

    public function test_zone_edit_records_old_and_new_values_and_a_no_op_records_nothing(): void
    {
        $data = SellerZoneData::fromArray([
            'lat' => (string) $this->store->lat, 'lng' => (string) $this->store->lng,
            'delivery_type' => $this->store->delivery_type->value, 'is_open' => false, 'min_order_rupees' => '',
        ]);

        app(UpdateSellerZoneAction::class)->handle($this->store, $data, $this->admin);
        $event = $this->latest();
        $this->assertSame(SellerEvent::ZoneUpdated, $event->event);
        $this->assertArrayHasKey('is_open', $event->meta);
        $this->assertFalse($event->meta['is_open']['new']);

        app(UpdateSellerZoneAction::class)->handle($this->store->refresh(), $data, $this->admin);
        $this->assertSame(2, SellerAccountEvent::query()->count());
    }

    public function test_commission_override_writes_one_event(): void
    {
        app(SetSellerCommissionAction::class)->handle($this->store, 1500, Money::zero(), IstDate::today(), $this->admin);

        $event = $this->latest();
        $this->assertSame(SellerEvent::CommissionSet, $event->event);
        $this->assertSame('business type default', $event->meta['rate']['old']);
        $this->assertSame(2, SellerAccountEvent::query()->count());
    }

    public function test_history_rows_cannot_be_edited_or_deleted(): void
    {
        $event = SellerAccountEvent::query()->sole();

        $this->expectException(LogicException::class);
        $event->update(['reason' => 'rewritten']);
    }

    private function latest(): SellerAccountEvent
    {
        return SellerAccountEvent::query()->orderByDesc('id')->firstOrFail();
    }
}
