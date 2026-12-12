<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Seller\RejectSellerDocumentAction;
use App\Actions\Seller\VerifySellerDocumentAction;
use App\Enums\SellerDocumentType;
use App\Enums\SellerStatus;
use App\Models\SellerDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Seller\Account\Livewire\KycDocuments;
use Tests\Smoke\Concerns\BuildsARivalKycDocument;
use Tests\Smoke\Concerns\BuildsASellerStore;
use Tests\Smoke\Concerns\MakesAnAdmin;
use Tests\TestCase;

/**
 * Account → KYC: one "KYC documents" table with an Upload button per row,
 * and bank details below it.
 *
 *   1. Only the KYC documents table and bank details render — no other card.
 *   2. Every document type uploads from its own row, privately, under a
 *      generated name; mime and size are refused against the field.
 *   3. A verified paper is locked; an unverified or rejected one may be replaced.
 *   4. Another store's document is neither readable nor deletable.
 *
 *   php artisan test --testsuite=Smoke
 */
final class SellerKycSmokeTest extends TestCase
{
    use BuildsARivalKycDocument, BuildsASellerStore, MakesAnAdmin, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->buildApprovedStore('smoke-kyc');

        // Approval needed verified papers; this file tests uploading from empty.
        $this->store->documents()->delete();
    }

    /** A pending store is sent here, so approval must not gate it. */
    public function test_a_pending_store_reaches_its_account_screens(): void
    {
        $this->store->forceFill(['status' => SellerStatus::Pending->value])->save();

        $this->actingAs($this->owner);

        $this->get(route('seller.kyc'))->assertOk();
        $this->get(route('seller.account'))->assertOk();
        // Its papers are not all verified yet, so the account status screen says what is missing.
        $this->get(route('seller.item.index'))->assertRedirect(route('seller.status'));
    }

    public function test_a_guest_is_sent_to_the_seller_login_url(): void
    {
        $this->get(route('seller.kyc'))->assertRedirect(route('seller.login'));
    }

    public function test_the_screen_shows_only_the_kyc_documents_table_and_bank_details(): void
    {
        $page = $this->actingAs($this->owner)->get(route('seller.kyc'))->assertOk();

        $page->assertSee('KYC documents')
            ->assertSee('data-kyc-documents', false)
            ->assertSee('id="bank-details"', false)
            ->assertDontSee('Upload a document')
            ->assertDontSee('Your documents')
            ->assertDontSee('KYC is compulsory')
            ->assertDontSee('Still to upload:');

        foreach (SellerDocumentType::cases() as $type) {
            $page->assertSee('data-kyc-row="'.$type->value.'"', false);
        }

        $page->assertSee('Aadhaar card — front')->assertSee('Aadhaar card — back')
            ->assertSee('PAN card — front')->assertSee('PAN card — back');
    }

    /** Each row is its own upload, stored privately under a generated name. */
    public function test_every_document_type_uploads_from_its_own_row(): void
    {
        foreach (SellerDocumentType::cases() as $type) {
            $this->upload($type, UploadedFile::fake()->create("my {$type->value}.pdf", 50, 'application/pdf'))
                ->assertHasNoErrors()
                ->assertRedirect(route('seller.kyc'));
        }

        $this->assertSame(count(SellerDocumentType::cases()), SellerDocument::query()->count());

        foreach (SellerDocumentType::cases() as $type) {
            $document = SellerDocument::query()->where('type', $type->value)->sole();
            $this->assertSame($this->store->seller_account_id, $document->seller_account_id);
            $this->assertSame("my {$type->value}.pdf", $document->original_name);
            $this->assertStringStartsWith("seller-documents/account-{$this->store->seller_account_id}/", $document->path);
            $this->assertStringNotContainsString('my ', $document->path);
            Storage::disk('local')->assertExists($document->path);
        }
    }

    public function test_the_upload_button_opens_a_modal_for_that_row(): void
    {
        Livewire::actingAs($this->owner)->test(KycDocuments::class)
            ->call('openUpload', SellerDocumentType::PanCardBack->value)
            ->assertSet('uploadType', 'pan_card_back')
            ->assertSee('Upload PAN card — back')
            ->call('closeUpload')
            ->assertSet('uploadType', null)
            ->call('openUpload', 'not-a-type')
            ->assertSet('uploadType', null);
    }

    public function test_a_traversing_filename_is_reduced_to_its_basename(): void
    {
        $this->upload(
            SellerDocumentType::AadhaarFront,
            UploadedFile::fake()->create('../../../etc/passwd.pdf', 10, 'application/pdf'),
        )->assertHasNoErrors();

        $this->assertSame('passwd.pdf', SellerDocument::query()->sole()->original_name);
    }

    public function test_a_wrong_mime_or_oversized_file_is_refused(): void
    {
        $this->upload(SellerDocumentType::PanCardFront, UploadedFile::fake()->create('x.exe', 10, 'application/x-msdownload'))
            ->assertHasErrors(['upload' => 'mimes'])
            ->assertDispatched('crud-focus-invalid', field: 'upload');

        $this->upload(SellerDocumentType::AadhaarBack, UploadedFile::fake()->create('big.pdf', 5000, 'application/pdf'))
            ->assertHasErrors(['upload' => 'max']);

        $this->upload(SellerDocumentType::AadhaarBack, null)->assertHasErrors(['upload' => 'required']);

        $this->assertSame(0, SellerDocument::query()->count());
    }

    public function test_a_second_upload_replaces_an_unverified_one(): void
    {
        $this->upload(SellerDocumentType::PanCardFront, UploadedFile::fake()->create('first.pdf', 10, 'application/pdf'));
        $first = SellerDocument::query()->sole();

        $this->upload(SellerDocumentType::PanCardFront, UploadedFile::fake()->create('second.pdf', 10, 'application/pdf'))
            ->assertHasNoErrors();

        $kept = SellerDocument::query()->sole();
        $this->assertSame('second.pdf', $kept->original_name);
        Storage::disk('local')->assertMissing($first->path);
    }

    /** A rejected paper shows its reason, and re-uploading starts it clean. */
    public function test_a_rejected_document_shows_why_and_can_be_replaced(): void
    {
        $this->upload(SellerDocumentType::AadhaarBack, UploadedFile::fake()->image('back.jpg'));
        app(RejectSellerDocumentAction::class)->handle(SellerDocument::query()->sole(), 'Address is cut off.', $this->anAdmin());

        Livewire::actingAs($this->owner)->test(KycDocuments::class)
            ->assertSee('Rejected')
            ->assertSee('Address is cut off.');

        $this->upload(SellerDocumentType::AadhaarBack, UploadedFile::fake()->image('back-2.jpg'))->assertHasNoErrors();

        $kept = SellerDocument::query()->sole();
        $this->assertSame('back-2.jpg', $kept->original_name);
        $this->assertFalse($kept->isRejected());
    }

    /** Once an admin has checked a paper, the seller may not swap it. */
    public function test_a_verified_document_is_locked(): void
    {
        $this->upload(SellerDocumentType::PanCardFront, UploadedFile::fake()->create('pan.pdf', 10, 'application/pdf'));
        $document = SellerDocument::query()->sole();
        app(VerifySellerDocumentAction::class)->handle($document, true, $this->anAdmin());

        $screen = Livewire::actingAs($this->owner)->test(KycDocuments::class)->assertSee('Locked');

        $screen->call('openUpload', SellerDocumentType::PanCardFront->value)->assertSet('uploadType', null);

        // Refused even when the modal state is forced.
        $this->upload(SellerDocumentType::PanCardFront, UploadedFile::fake()->create('swap.pdf', 10, 'application/pdf'));

        $this->assertSame('pan.pdf', SellerDocument::query()->sole()->original_name);
        Storage::disk('local')->assertExists($document->fresh()->path);
    }

    /** Once uploaded a paper is locked to its row: Replace only, no withdraw control or action. */
    public function test_an_uploaded_document_can_only_be_replaced(): void
    {
        Livewire::actingAs($this->owner)->test(KycDocuments::class)
            ->assertSeeHtml('data-kyc-action="upload"')
            ->assertDontSeeHtml('data-kyc-action="replace"');

        $this->upload(SellerDocumentType::BankProof, UploadedFile::fake()->image('passbook.jpg'));
        $document = SellerDocument::query()->sole();

        Livewire::actingAs($this->owner)->test(KycDocuments::class)
            ->assertSeeHtml('data-kyc-action="replace"')
            ->assertSee('Replace')
            ->assertDontSeeHtml('data-crud-action="withdraw"');

        $this->assertFalse(method_exists(KycDocuments::class, 'rowAction'));
        Storage::disk('local')->assertExists($document->path);
    }

    /** IDOR: a rival's paper is a 404 to view and untouched by an upload. */
    public function test_another_stores_document_cannot_be_viewed_or_replaced(): void
    {
        $rival = $this->buildRivalDocument();

        $this->actingAs($this->owner)
            ->get(route('seller.kyc.document', ['document' => $rival->id]))
            ->assertNotFound();

        $this->upload(SellerDocumentType::PanCardFront, UploadedFile::fake()->create('mine.pdf', 10, 'application/pdf'));

        $this->assertSame('rival-pan.pdf', $rival->fresh()->original_name);
        $this->assertSame($this->store->seller_account_id, SellerDocument::query()->where('original_name', 'mine.pdf')->sole()->seller_account_id);
    }

    public function test_a_seller_can_view_its_own_document(): void
    {
        $this->upload(SellerDocumentType::PanCardBack, UploadedFile::fake()->create('pan.pdf', 10, 'application/pdf'));

        $this->actingAs($this->owner)
            ->get(route('seller.kyc.document', ['document' => SellerDocument::query()->sole()->id]))
            ->assertOk();
    }

    private function upload(SellerDocumentType $type, ?UploadedFile $file): Testable
    {
        return Livewire::actingAs($this->owner)
            ->test(KycDocuments::class)
            ->set('uploadType', $type->value)
            ->set('upload', $file)
            ->call('save');
    }
}
