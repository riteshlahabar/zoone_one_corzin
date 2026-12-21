<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Seller\CreateStoreAction;
use App\Actions\Seller\Data\StoreData;
use App\Actions\Seller\DeleteSellerDocumentAction;
use App\Actions\Seller\PublishStoreAction;
use App\Actions\Seller\RejectSellerDocumentAction;
use App\Actions\Seller\StoreSellerDocumentAction;
use App\Actions\Seller\VerifySellerDocumentAction;
use App\Enums\OrderStatus;
use App\Enums\SellerDocumentType;
use App\Enums\SellerEvent;
use App\Enums\SellerStatus;
use App\Exceptions\CartLineDeniedException;
use App\Models\SellerAccountEvent;
use App\Models\SellerDocument;
use App\Repositories\Contracts\ItemRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Livewire\Livewire;
use Modules\Seller\Order\Livewire\OrderDetail;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionClass;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\TestCase;

/**
 * An approved seller who edits or deletes a verified KYC paper keeps the panel
 * to finish open work, while the store stays hidden until ZooneOne verifies
 * again. Nobody else gets past the gate.
 *
 *   php artisan test --filter=SellerKycRecheckSmokeTest
 */
final class SellerKycRecheckSmokeTest extends TestCase
{
    use BuildsACustomerBasket;
    use RefreshDatabase;

    private const TYPE = SellerDocumentType::PanCardFront;

    private const NOTICE = 'Your KYC papers are being checked again';

    private const PANEL = [
        'seller.dashboard', 'seller.order.incoming', 'seller.order.active', 'seller.item.index',
        'seller.wallet.index', 'seller.booking.index', 'seller.payout.index',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->buildBasketFixture('kyc-recheck');
    }

    /** @return array<string, array{string}> */
    public static function changes(): array
    {
        return ['edited' => ['edit'], 'deleted' => ['delete'], 'edited, then rejected by admin' => ['reject']];
    }

    #[DataProvider('changes')]
    public function test_the_seller_keeps_the_panel_and_is_told_why_the_store_is_hidden(string $change): void
    {
        $this->changePaper($change);

        $this->actingAs($this->owner);
        foreach (self::PANEL as $screen) {
            $this->get(route($screen))->assertOk()->assertSeeText(self::NOTICE)->assertDontSeeText('keeps trading normally');
        }

        // The whole menu, not the restricted one.
        $this->get(route('seller.kyc'))->assertOk()->assertSee(route('seller.wallet.index'), false);
        $this->get(route('seller.status'))->assertOk()->assertSeeText(self::NOTICE)
            ->assertDontSeeText('You can create your store once')->assertDontSeeText('cannot start selling yet');
    }

    public function test_an_open_order_is_still_finished(): void
    {
        $order = $this->makePlacedOrder([[$this->makePublishedItem('Rice', '300'), 1]]);
        $this->changePaper('edit');

        $this->actingAs($this->owner)->get(route('seller.order.show', ['id' => $order->id]))->assertOk();
        Livewire::actingAs($this->owner)->test(OrderDetail::class, ['id' => $order->id])
            ->call('move', OrderStatus::Accepted->value)->assertHasNoErrors();

        $this->assertSame(OrderStatus::Accepted, $order->refresh()->status);
    }

    #[DataProvider('changes')]
    public function test_the_store_stays_hidden_and_takes_nothing_new(string $change): void
    {
        $item = $this->makePublishedItem('Rice', '300');
        $this->changePaper($change);

        $this->assertNull(app(ItemRepositoryContract::class)->findPubliclyListed((int) $item->id));
        $this->assertNull(app(SellerRepositoryContract::class)->findPubliclyListed((int) $this->store->id));

        $this->expectException(CartLineDeniedException::class);
        $this->addToBasket($item->fresh());
    }

    public function test_stores_cannot_be_published_or_created_meanwhile(): void
    {
        $this->store->forceFill(['is_published' => false])->save();
        $this->changePaper('edit');

        $this->actingAs($this->owner)->get(route('seller.stores.create'))->assertRedirect(route('seller.stores.index'));
        $this->get(route('seller.stores.index'))->assertOk()->assertSeeText(self::NOTICE);

        $attempts = [
            fn () => app(PublishStoreAction::class)->publish($this->store->fresh(), $this->owner),
            fn () => app(CreateStoreAction::class)->handle(
                $this->store->account->fresh(),
                // Refused before any field is read.
                (new ReflectionClass(StoreData::class))->newInstanceWithoutConstructor(),
            ),
        ];

        foreach ($attempts as $attempt) {
            try {
                $attempt();
                $this->fail('A store was published or created while KYC is being checked again.');
            } catch (InvalidArgumentException $e) {
                $this->assertStringContainsString('KYC verification', $e->getMessage());
            }
        }
    }

    public function test_verifying_again_brings_the_store_back(): void
    {
        $this->changePaper('edit');
        app(VerifySellerDocumentAction::class)->handle($this->paper(), true, $this->marketplaceAdmin);

        $this->actingAs($this->owner)->get(route('seller.dashboard'))->assertOk()->assertDontSeeText(self::NOTICE);
        $this->assertNotNull(app(SellerRepositoryContract::class)->findPubliclyListed((int) $this->store->id));
    }

    /** @return array<string, array{SellerStatus}> */
    public static function closedAccounts(): array
    {
        return [
            'never approved' => [SellerStatus::Pending], 'rejected' => [SellerStatus::Rejected],
            'suspended' => [SellerStatus::Suspended], 'inactive' => [SellerStatus::Inactive],
        ];
    }

    #[DataProvider('closedAccounts')]
    public function test_an_account_that_is_not_approved_stays_out(SellerStatus $status): void
    {
        $this->changePaper('edit');
        $this->store->account->forceFill(['status' => $status->value])->save();

        $this->assertShutOut();
    }

    /** Approved before KYC became compulsory: the missing papers were never verified. */
    public function test_a_paper_that_was_never_verified_opens_nothing(): void
    {
        SellerDocument::query()->update(['verified_at' => null]);
        $this->changePaper('edit');
        $this->assertShutOut();

        $this->changePaper('delete');
        $this->assertShutOut();
    }

    /** The seller changed one paper, but another compulsory one was never verified. */
    public function test_every_missing_paper_must_have_been_verified_before(): void
    {
        SellerDocument::query()->where('type', SellerDocumentType::AadhaarBack->value)->update(['verified_at' => null]);
        $this->changePaper('edit');

        $this->assertShutOut();
    }

    /** The PAN back is retired: an old unchecked or rejected one neither hides the store nor starts a recheck. */
    public function test_an_old_pan_back_starts_no_recheck(): void
    {
        SellerDocument::query()->create([
            'seller_account_id' => $this->store->seller_account_id, 'type' => SellerDocumentType::PanCardBack->value,
            'original_name' => 'back.pdf', 'path' => 'kyc/back.pdf', 'mime' => 'application/pdf', 'size_bytes' => 10,
        ])->forceFill(['rejected_at' => now(), 'rejection_reason' => 'Blurred'])->save();

        $this->actingAs($this->owner)->get(route('seller.dashboard'))->assertOk()->assertDontSeeText(self::NOTICE);
        $this->assertNotNull(app(SellerRepositoryContract::class)->findPubliclyListed((int) $this->store->id));
    }

    /** The PAN card was "PAN card — front" in the history written before 21-12-2026. */
    public function test_a_recheck_begun_under_the_old_label_goes_on(): void
    {
        $this->changePaper('edit');

        $event = SellerAccountEvent::query()->where('event', SellerEvent::KycDocumentReplaced->value)->latest('id')->firstOrFail();
        DB::table('seller_account_events')->where('id', $event->id)
            ->update(['meta' => json_encode([...$event->meta, 'document' => 'PAN card — front'])]);

        $this->actingAs($this->owner)->get(route('seller.dashboard'))->assertOk()->assertSeeText(self::NOTICE);
    }

    /** ZooneOne taking its own tick away is a decision against the paper, not a recheck. */
    public function test_a_paper_unverified_or_rejected_by_admin_stays_out(): void
    {
        $this->changePaper('edit');
        app(VerifySellerDocumentAction::class)->handle($this->paper(), true, $this->marketplaceAdmin);
        app(VerifySellerDocumentAction::class)->handle($this->paper(), false, $this->marketplaceAdmin);
        $this->assertShutOut();

        app(VerifySellerDocumentAction::class)->handle($this->paper(), true, $this->marketplaceAdmin);
        app(RejectSellerDocumentAction::class)->handle($this->paper(), 'Not readable', $this->marketplaceAdmin);
        $this->assertShutOut();

        // A new upload after that decision does not reopen it either.
        $this->changePaper('edit');
        $this->assertShutOut();
    }

    public function test_a_suspended_store_of_a_rechecked_seller_stays_shut(): void
    {
        $this->changePaper('edit');
        $this->store->forceFill(['status' => SellerStatus::Suspended->value])->save();

        $this->actingAs($this->owner)->get(route('seller.order.incoming'))->assertRedirect(route('seller.stores.index'));
    }

    private function assertShutOut(): void
    {
        $this->actingAs($this->owner);

        foreach (self::PANEL as $screen) {
            $this->get(route($screen))->assertRedirect(route('seller.status'));
        }

        $this->get(route('seller.status'))->assertOk()->assertDontSeeText(self::NOTICE)
            ->assertDontSee(route('seller.wallet.index'), false);
    }

    private function changePaper(string $change): void
    {
        $account = $this->store->account->fresh();

        if ($change === 'delete') {
            app(DeleteSellerDocumentAction::class)->handle($account, self::TYPE, $this->owner);

            return;
        }

        $file = UploadedFile::fake()->createWithContent('new.pdf', "%PDF-1.4\n%%EOF\n");
        $paper = app(StoreSellerDocumentAction::class)->handle($account, self::TYPE, $file, $this->owner);

        if ($change === 'reject') {
            app(RejectSellerDocumentAction::class)->handle($paper, 'Not readable', $this->marketplaceAdmin);
        }
    }

    private function paper(): SellerDocument
    {
        return $this->store->account->documents()->where('type', self::TYPE->value)->sole();
    }
}
