<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Seller\VerifySellerDocumentAction;
use App\Enums\SellerDocumentType;
use App\Enums\SellerStatus;
use App\Enums\UserRole;
use App\Models\Seller;
use App\Models\SellerDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Seller\Account\Livewire\KycDocuments;
use Tests\Smoke\Concerns\BuildsASellerStore;
use Tests\TestCase;

/**
 * Account → KYC documents: the seller's own uploads.
 *
 * Four rules are worth a test each, because this is the one screen in the
 * panel that writes a file:
 *
 *   1. Mime and size are refused with a message against the field.
 *   2. The stored path is generated, never the client filename.
 *   3. A verified paper is locked; an unverified one may be replaced.
 *   4. Another store's document is neither readable nor deletable.
 *
 *   php artisan test --testsuite=Smoke
 */
final class SellerKycSmokeTest extends TestCase
{
    use BuildsASellerStore, RefreshDatabase;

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

        // While the trading screens stay shut, as they were before.
        $this->get(route('seller.item.index'))->assertRedirect(route('seller.status'));
    }

    public function test_a_guest_is_sent_to_the_seller_login_url(): void
    {
        $this->get(route('seller.kyc'))->assertRedirect(route('seller.login'));
        $this->get(route('seller.account'))->assertRedirect(route('seller.login'));
    }

    /**
     * An upload lands on the private disk under a generated name, with the
     * name the seller chose kept as data rather than as a path.
     */
    public function test_an_upload_is_stored_privately_under_a_generated_name(): void
    {
        $this->upload(SellerDocumentType::PanCard, UploadedFile::fake()->create('my pan.pdf', 120, 'application/pdf'))
            ->assertHasNoErrors();

        $document = SellerDocument::query()->sole();

        $this->assertSame($this->store->id, $document->seller_id);
        $this->assertSame(SellerDocumentType::PanCard, $document->type);
        $this->assertSame('my pan.pdf', $document->original_name);
        $this->assertStringStartsWith("seller-documents/{$this->store->id}/", $document->path);
        $this->assertStringNotContainsString('my pan', $document->path);
        $this->assertNull($document->verified_at);

        Storage::disk('local')->assertExists($document->path);
    }

    /** A crafted filename is kept as a basename, so it cannot read as a path. */
    public function test_a_traversing_filename_is_reduced_to_its_basename(): void
    {
        $this->upload(
            SellerDocumentType::Aadhaar,
            UploadedFile::fake()->create('../../../etc/passwd.pdf', 10, 'application/pdf'),
        )->assertHasNoErrors();

        $this->assertSame('passwd.pdf', SellerDocument::query()->sole()->original_name);
    }

    public function test_a_file_that_is_not_a_pdf_or_image_is_refused(): void
    {
        $this->upload(SellerDocumentType::PanCard, UploadedFile::fake()->create('x.exe', 10, 'application/x-msdownload'))
            ->assertHasErrors(['upload' => 'mimes']);

        $this->assertSame(0, SellerDocument::query()->count());
    }

    public function test_a_file_over_four_megabytes_is_refused(): void
    {
        $this->upload(SellerDocumentType::PanCard, UploadedFile::fake()->create('big.pdf', 5000, 'application/pdf'))
            ->assertHasErrors(['upload' => 'max']);

        $this->assertSame(0, SellerDocument::query()->count());
    }

    public function test_a_document_type_must_be_chosen(): void
    {
        Livewire::actingAs($this->owner)
            ->test(KycDocuments::class)
            ->set('upload', UploadedFile::fake()->image('shop.jpg'))
            ->call('save')
            ->assertHasErrors(['type' => 'required']);
    }

    /**
     * Re-uploading replaces the paper it supersedes, row and file together, so
     * the admin viewer never has two PAN cards to choose between.
     */
    public function test_a_second_upload_replaces_an_unverified_one(): void
    {
        $this->upload(SellerDocumentType::PanCard, UploadedFile::fake()->create('first.pdf', 10, 'application/pdf'));

        $first = SellerDocument::query()->sole();

        $this->upload(SellerDocumentType::PanCard, UploadedFile::fake()->create('second.pdf', 10, 'application/pdf'))
            ->assertHasNoErrors();

        $kept = SellerDocument::query()->sole();

        $this->assertSame('second.pdf', $kept->original_name);
        Storage::disk('local')->assertMissing($first->path);
        Storage::disk('local')->assertExists($kept->path);
    }

    /** Once an admin has checked a paper, the seller may not swap it. */
    public function test_a_verified_document_cannot_be_replaced_or_withdrawn(): void
    {
        $this->upload(SellerDocumentType::PanCard, UploadedFile::fake()->create('pan.pdf', 10, 'application/pdf'));

        $document = SellerDocument::query()->sole();
        $admin = User::query()->create([
            'name' => 'KYC Admin',
            'email' => 'kyc-verify-admin@zooneone.test',
            'password' => 'password',
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);
        app(VerifySellerDocumentAction::class)->handle($document, true, $admin);

        // Not offered in the select at all.
        $screen = Livewire::actingAs($this->owner)->test(KycDocuments::class);
        $this->assertArrayNotHasKey('pan_card', $screen->viewData('typeOptions'));

        // And refused if asked for anyway.
        $screen->set('type', SellerDocumentType::PanCard->value)
            ->set('upload', UploadedFile::fake()->create('swap.pdf', 10, 'application/pdf'))
            ->call('save');

        $screen->call('rowAction', 'withdraw', $document->id);

        $this->assertSame('pan.pdf', SellerDocument::query()->sole()->original_name);
        Storage::disk('local')->assertExists($document->fresh()->path);
    }

    public function test_an_unverified_document_can_be_withdrawn(): void
    {
        $this->upload(SellerDocumentType::BankProof, UploadedFile::fake()->image('passbook.jpg'));

        $document = SellerDocument::query()->sole();

        Livewire::actingAs($this->owner)
            ->test(KycDocuments::class)
            ->call('rowAction', 'withdraw', $document->id);

        $this->assertSame(0, SellerDocument::query()->count());
        Storage::disk('local')->assertMissing($document->path);
    }

    /**
     * The one id in the Account routes. A rival's document is a 404 on the
     * download and a no-op on the withdrawal — never a leak, never a delete.
     */
    public function test_another_stores_document_is_neither_readable_nor_deletable(): void
    {
        $rival = $this->buildRivalDocument();

        $this->actingAs($this->owner)
            ->get(route('seller.kyc.document', ['document' => $rival->id]))
            ->assertNotFound();

        Livewire::actingAs($this->owner)
            ->test(KycDocuments::class)
            ->call('rowAction', 'withdraw', $rival->id);

        $this->assertNotNull($rival->fresh());
    }

    public function test_a_seller_can_read_back_its_own_document(): void
    {
        $this->upload(SellerDocumentType::PanCard, UploadedFile::fake()->create('pan.pdf', 10, 'application/pdf'));

        $this->actingAs($this->owner)
            ->get(route('seller.kyc.document', ['document' => SellerDocument::query()->sole()->id]))
            ->assertOk();
    }

    /** The screen names what is still missing, so approval is never a guess. */
    public function test_the_screen_lists_the_required_papers_still_missing(): void
    {
        $screen = Livewire::actingAs($this->owner)->test(KycDocuments::class);

        $this->assertSame(
            ['PAN card', 'Aadhaar', 'Bank proof'],
            array_map(fn (SellerDocumentType $type) => $type->label(), $screen->viewData('missing')),
        );

        $this->upload(SellerDocumentType::PanCard, UploadedFile::fake()->create('pan.pdf', 10, 'application/pdf'));

        $this->assertSame(
            ['Aadhaar', 'Bank proof'],
            array_map(
                fn (SellerDocumentType $type) => $type->label(),
                Livewire::actingAs($this->owner)->test(KycDocuments::class)->viewData('missing'),
            ),
        );
    }

    private function upload(SellerDocumentType $type, UploadedFile $file): Testable
    {
        return Livewire::actingAs($this->owner)
            ->test(KycDocuments::class)
            ->set('type', $type->value)
            ->set('upload', $file)
            ->call('save');
    }

    /** A second store with one document of its own, for the scoping cases. */
    private function buildRivalDocument(): SellerDocument
    {
        $rivalOwner = User::query()->create([
            'name' => 'Rival Seller',
            'email' => 'smoke-kyc-rival@zooneone.test',
            'password' => 'password',
            'role' => UserRole::Seller,
            'is_active' => true,
        ]);

        $rival = Seller::query()->create([
            'user_id' => $rivalOwner->id,
            'super_category_id' => $this->vertical->id,
            'store_name' => 'Rival Kitchen',
            'slug' => 'rival-kitchen',
            'phone' => '9900110033',
            'address_line' => '2 Test Road',
            'city' => 'Pune',
            'state' => 'Maharashtra',
            'pincode' => '411001',
            'lat' => '18.5204303',
            'lng' => '73.8567437',
            'zone_radius_km' => '5.00',
            'delivery_type' => $this->store->delivery_type->value,
        ]);

        return SellerDocument::query()->create([
            'seller_id' => $rival->id,
            'type' => SellerDocumentType::PanCard->value,
            'original_name' => 'rival-pan.pdf',
            'path' => "seller-documents/{$rival->id}/rival.pdf",
            'mime' => 'application/pdf',
            'size_bytes' => 1024,
        ]);
    }
}
