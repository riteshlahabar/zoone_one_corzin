<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Seller\DecideSellerAccountAction;
use App\Actions\Seller\RejectSellerDocumentAction;
use App\Actions\Seller\VerifySellerDocumentAction;
use App\Enums\SellerDocumentType;
use App\Enums\SellerEvent;
use App\Enums\SellerEventActor;
use App\Enums\SellerStatus;
use App\Enums\UserRole;
use App\Exceptions\KycIncompleteException;
use App\Models\SellerAccountEvent;
use App\Models\SellerDocument;
use App\Models\User;
use App\Repositories\Contracts\SellerRepositoryContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Admin\Vendor\Livewire\VendorList;
use Modules\Admin\Vendor\Livewire\VendorReview;
use Modules\Seller\Account\Livewire\KycDocuments;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Smoke\Concerns\BuildsARivalKycDocument;
use Tests\Smoke\Concerns\BuildsASellerStore;
use Tests\Smoke\Concerns\MakesAnAdmin;
use Tests\TestCase;

/**
 * Account → KYC: the seller adds, views, edits and deletes every document at
 * any status. An edited paper is unchecked again, each change is in the
 * account history, and nobody else can reach the papers.
 *
 *   php artisan test --testsuite=Smoke
 */
final class SellerKycCrudSmokeTest extends TestCase
{
    use BuildsARivalKycDocument, BuildsASellerStore, MakesAnAdmin, RefreshDatabase;

    private const TYPE = SellerDocumentType::PanCardFront;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->buildApprovedStore('smoke-kyc-crud');
    }

    /** @return array<string, array{string}> */
    public static function statuses(): array
    {
        return ['awaiting check' => ['Awaiting check'], 'rejected' => ['Rejected'], 'verified' => ['Verified']];
    }

    #[DataProvider('statuses')]
    public function test_a_document_is_viewed_and_edited_at_every_status(string $status): void
    {
        $before = $this->paperAt($status);

        $this->screen()->assertSee($status)
            ->assertSeeHtml('data-kyc-action="view"')
            ->assertSeeHtml('data-kyc-action="edit"')
            ->assertSeeHtml('data-kyc-action="delete"')
            ->assertDontSee('Locked')->assertDontSee('locked')->assertDontSeeHtml('data-feather="lock"')
            ->call('openUpload', self::TYPE->value)
            ->assertSet('uploadType', self::TYPE->value)
            ->assertSee('Edit PAN card — front')
            ->assertSee('Current file: old.pdf');

        $this->actingAs($this->owner)->get(route('seller.kyc.document', ['document' => $before->id]))->assertOk();

        $this->save('new.pdf')->assertHasNoErrors()->assertRedirect(route('seller.kyc'));

        $after = $this->paper();
        $this->assertSame('new.pdf', $after->original_name);
        $this->assertSame('Awaiting check', $after->statusLabel());
        $this->assertNull($after->verified_at);
        $this->assertNull($after->rejected_at);
        $this->assertNull($after->rejection_reason);
        Storage::disk('local')->assertMissing($before->path);
        Storage::disk('local')->assertExists($after->path);

        $event = $this->latestEvent(SellerEvent::KycDocumentReplaced);
        $this->assertSame(['old' => 'old.pdf', 'new' => 'new.pdf'], $event->meta['file']);
        $this->assertSame(['old' => $status, 'new' => 'Awaiting check'], $event->meta['document_status']);
    }

    #[DataProvider('statuses')]
    public function test_a_document_is_deleted_at_every_status(string $status): void
    {
        $document = $this->paperAt($status);

        $this->screen()->assertSeeHtml('data-crud-title="Delete this document?"')
            ->call('rowAction', 'delete', $document->id)
            ->assertRedirect(route('seller.kyc'));

        $this->assertNull($document->fresh());
        Storage::disk('local')->assertMissing($document->path);

        $event = $this->latestEvent(SellerEvent::KycDocumentDeleted);
        $this->assertSame('old.pdf', $event->meta['file']);
        $this->assertSame($status, $event->meta['status_before']);

        // Missing again, so it is offered for adding; a second delete changes nothing.
        $this->screen()->assertSee('Not uploaded')->assertSeeHtml('aria-label="Add PAN card — front"')
            ->call('rowAction', 'delete', $document->id);
        $this->assertSame(1, SellerAccountEvent::query()->where('event', SellerEvent::KycDocumentDeleted->value)->count());
    }

    public function test_a_missing_document_is_added_and_recorded(): void
    {
        $this->store->documents()->delete();

        $this->save('first.pdf')->assertHasNoErrors();

        $this->assertSame('Awaiting check', $this->paper()->statusLabel());
        $this->assertSame('first.pdf', $this->latestEvent(SellerEvent::KycDocumentUploaded)->meta['file']);
    }

    /** A refused file leaves the verified paper, its file and the history alone. */
    public function test_an_invalid_edit_changes_nothing(): void
    {
        $document = $this->paperAt('Verified');

        $this->screen()->set('uploadType', self::TYPE->value)
            ->set('upload', UploadedFile::fake()->create('shell.php', 5, 'application/x-php'))
            ->call('save')
            ->assertHasErrors(['upload' => 'mimes'])
            ->assertDispatched('crud-focus-invalid', field: 'upload');

        $this->save(null)->assertHasErrors(['upload' => 'required']);

        $this->assertTrue($document->fresh()->isVerified());
        Storage::disk('local')->assertExists($document->path);
        $this->assertSame(0, SellerAccountEvent::query()->where('event', SellerEvent::KycDocumentReplaced->value)->count());
    }

    /** A store's FSSAI document shares the type, but is not one of the KYC papers. */
    public function test_a_stores_fssai_document_is_untouched(): void
    {
        $fssai = SellerDocument::query()->create([
            'seller_account_id' => $this->store->seller_account_id, 'seller_id' => $this->store->id,
            'type' => SellerDocumentType::FssaiLicence->value, 'original_name' => 'store.pdf',
            'path' => 'seller-documents/store.pdf', 'mime' => 'application/pdf', 'size_bytes' => 10,
        ]);

        $this->save('kyc.pdf', SellerDocumentType::FssaiLicence)->assertHasNoErrors();
        $this->screen()->call('rowAction', 'delete', $fssai->id);

        $this->assertNotNull($fssai->fresh());
    }

    public function test_approval_is_blocked_while_a_paper_is_missing_or_awaiting(): void
    {
        $account = $this->store->account;
        $account->forceFill(['status' => SellerStatus::Pending->value])->save();
        $admin = $this->anAdmin();

        $this->screen()->call('rowAction', 'delete', $this->paperAt('Verified')->id);
        $this->assertApprovalRefused('not uploaded');

        $this->save('again.pdf');
        $this->assertApprovalRefused('uploaded, not verified');

        app(VerifySellerDocumentAction::class)->handle($this->paper(), true, $admin);
        app(DecideSellerAccountAction::class)->approve($account->fresh(), $admin);
        $this->assertTrue($account->fresh()->isApproved());
    }

    /**
     * Nothing is suspended or unpublished by an edit, but the existing trading
     * rule (KycRequirement) hides the stores until the paper is verified.
     * Seller and admin are both told so.
     */
    public function test_an_approved_account_keeps_its_status_and_both_sides_see_the_effect(): void
    {
        $this->paperAt('Verified');
        $this->screen()->call('openUpload', self::TYPE->value)->assertSeeHtml('data-kyc-trading-warning');

        $this->save('new.pdf');

        $this->assertTrue($this->store->account->fresh()->isApproved());
        $this->assertSame(SellerStatus::Approved, $this->store->fresh()->status);
        $this->assertTrue($this->store->fresh()->is_published);
        $this->assertNull(app(SellerRepositoryContract::class)->findPubliclyListed((int) $this->store->id));

        $admin = $this->anAdmin();
        $review = Livewire::actingAs($admin)->test(VendorReview::class, ['id' => $this->store->seller_account_id])
            ->assertSeeHtml('data-kyc-unmet')->assertSee('Awaiting check')
            ->assertSee('KYC document edited')->assertSee('old.pdf → new.pdf');
        Livewire::actingAs($admin)->test(VendorList::class)->assertSee('1 to check');

        $review->call('verifyDocument', $this->paper()->id)->assertDontSeeHtml('data-kyc-unmet');
        $this->assertNotNull(app(SellerRepositoryContract::class)->findPubliclyListed((int) $this->store->id));

        $this->screen()->call('rowAction', 'delete', $this->paper()->id);
        Livewire::actingAs($admin)->test(VendorList::class)->assertSee('1 missing');
    }

    public function test_another_seller_a_customer_and_a_guest_are_refused(): void
    {
        $rival = $this->buildRivalDocument();
        Storage::disk('local')->put($rival->path, 'rival');
        $url = route('seller.kyc.document', ['document' => $rival->id]);

        $this->get($url)->assertRedirect(route('seller.login'));

        $this->actingAs($this->owner)->get($url)->assertNotFound();
        $this->screen()->call('rowAction', 'delete', $rival->id);
        $this->save('mine.pdf');

        $this->assertSame('rival-pan.pdf', $rival->fresh()->original_name);
        Storage::disk('local')->assertExists($rival->path);

        $customer = User::query()->create([
            'name' => 'Smoke Customer', 'email' => 'smoke-kyc-customer@zooneone.test',
            'password' => 'password', 'role' => UserRole::Customer, 'is_active' => true,
        ]);
        $this->assertNotSame(200, $this->actingAs($customer)->get($url)->getStatusCode());
        $this->assertNotSame(200, $this->actingAs($customer)->get(route('seller.kyc'))->getStatusCode());
        Livewire::actingAs($customer)->test(KycDocuments::class)->assertNotFound();
    }

    private function assertApprovalRefused(string $why): void
    {
        try {
            app(DecideSellerAccountAction::class)->approve($this->store->account->fresh(), $this->anAdmin());
            $this->fail('Approval went through without every required paper verified.');
        } catch (KycIncompleteException $e) {
            $this->assertStringContainsString($why, $e->getMessage());
        }
    }

    /** The PAN front, uploaded through the screen and brought to one status by the admin Actions. */
    private function paperAt(string $status): SellerDocument
    {
        $this->save('old.pdf')->assertHasNoErrors();

        match ($status) {
            'Verified' => app(VerifySellerDocumentAction::class)->handle($this->paper(), true, $this->anAdmin()),
            'Rejected' => app(RejectSellerDocumentAction::class)->handle($this->paper(), 'Corner is cut off.', $this->anAdmin()),
            default => null,
        };
        SellerAccountEvent::query()->toBase()->delete();

        return $this->paper();
    }

    private function paper(): SellerDocument
    {
        return $this->store->documents()->where('type', self::TYPE->value)->sole();
    }

    private function latestEvent(SellerEvent $type): SellerAccountEvent
    {
        $event = SellerAccountEvent::query()->where('event', $type->value)->sole();
        $this->assertSame(SellerEventActor::Seller, $event->actor_type);
        $this->assertSame((int) $this->owner->id, (int) $event->actor_user_id);
        $this->assertSame((int) $this->store->seller_account_id, (int) $event->seller_account_id);
        $this->assertNotNull($event->created_at);

        return $event;
    }

    private function screen(): Testable
    {
        return Livewire::actingAs($this->owner)->test(KycDocuments::class);
    }

    private function save(?string $name, SellerDocumentType $type = self::TYPE): Testable
    {
        return $this->screen()->set('uploadType', $type->value)
            ->set('upload', $name === null ? null : UploadedFile::fake()->create($name, 10, 'application/pdf'))
            ->call('save');
    }
}
