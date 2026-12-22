<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\SellerDocumentType;
use App\Enums\UserRole;
use App\Models\SellerDocument;
use App\Models\User;
use App\Repositories\Contracts\SellerRepositoryContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Modules\Admin\Seller\Livewire\SellerReview;
use Tests\Smoke\Concerns\BuildsARivalKycDocument;
use Tests\Smoke\Concerns\BuildsASellerStore;
use Tests\TestCase;

/**
 * Admin KYC cards: one card per document type, View shows the file in the
 * shared popup on the page, and the document route streams it inline, admin-only and
 * scoped to the seller under review.
 *
 *   php artisan test --testsuite=Smoke
 */
final class AdminKycCardsSmokeTest extends TestCase
{
    use BuildsARivalKycDocument, BuildsASellerStore, RefreshDatabase;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->buildApprovedStore('smoke-kyc-cards');
        $this->admin = User::query()->where('role', UserRole::Admin)->firstOrFail();
    }

    public function test_one_card_per_type_with_status_and_buttons(): void
    {
        $this->paper(SellerDocumentType::AadhaarBack)->forceFill(['verified_at' => null])->save();
        $this->paper(SellerDocumentType::PanCardFront)->forceFill([
            'verified_at' => null, 'rejected_at' => now(), 'rejection_reason' => 'Corner is cut off.',
        ])->save();

        $html = Livewire::actingAs($this->admin)->test(SellerReview::class, ['id' => $this->store->id])->html();

        $this->assertSame(count(SellerDocumentType::asked()), substr_count($html, 'data-kyc-card="'));
        $this->assertStringContainsString('data-kyc-status="missing"', $html);
        $this->assertStringContainsString('data-kyc-status="verified"', $html);
        $this->assertStringContainsString('data-kyc-status="pending"', $html);
        $this->assertStringContainsString('Corner is cut off.', $html);
        $this->assertSame(count(SellerDocumentType::required()), substr_count($html, 'data-kyc-open'));
        // Only the pending and the rejected paper may still be verified.
        $this->assertSame(2, substr_count($html, 'data-kyc-verify'));
        // Reject is a button of the same size as Verify, not a small link.
        $this->assertMatchesRegularExpression('#class="btn btn-sm btn-primary"[^>]*data-kyc-verify#', $html);
        $this->assertMatchesRegularExpression('#class="btn btn-sm btn-outline-danger"[^>]*data-kyc-reject data-viewer-action="reject"#', $html);
        $this->assertStringNotContainsString('target="_blank"', $html);
        $this->assertMatchesRegularExpression('#Uploaded \d{2}/\d{2}/\d{4} \d{2}:\d{2} (AM|PM) IST#', $html);
    }

    /** An old PAN back stays viewable, with nothing to decide and no star. */
    public function test_an_old_pan_back_is_an_extra_that_can_only_be_viewed(): void
    {
        $old = $this->store->documents()->create([
            'type' => SellerDocumentType::PanCardBack->value, 'original_name' => 'back.pdf',
            'path' => 'kyc/back.pdf', 'mime' => 'application/pdf', 'size_bytes' => 10,
        ]);

        Livewire::actingAs($this->admin)->test(SellerReview::class, ['id' => $this->store->id])
            ->assertSeeHtml('data-kyc-card="pan_card_back"')
            ->assertSeeHtml('href="'.$this->url((int) $this->store->id, $old->id).'"')
            ->assertSee('No longer needed')
            ->assertDontSeeHtml('data-kyc-verify')
            ->assertDontSeeHtml('data-kyc-reject');

        $row = app(SellerRepositoryContract::class)->query()->findOrFail($this->store->id);
        $this->assertSame(count(SellerDocumentType::required()), (int) $row->documents_count);
        $this->assertSame(0, (int) $row->unverified_documents_count);
    }

    public function test_a_grandfathered_store_sees_its_back_sides_waived(): void
    {
        $this->store->account->forceFill(['kyc_back_sides_waived' => true])->save();
        $this->paper(SellerDocumentType::AadhaarBack)->delete();

        Livewire::actingAs($this->admin)->test(SellerReview::class, ['id' => $this->store->id])
            ->assertSee('Waived: this store was approved before back sides were required.');
    }

    public function test_view_opens_the_popup_which_offers_the_cards_verify_and_reject(): void
    {
        $document = $this->paper(SellerDocumentType::AadhaarBack);
        $document->forceFill(['verified_at' => null, 'original_name' => 'a"><b>.pdf'])->save();

        $html = Livewire::actingAs($this->admin)->test(SellerReview::class, ['id' => $this->store->id])
            ->assertSeeHtml('data-viewer="'.SellerDocumentType::AadhaarBack->label().'" data-viewer-group="kyc" data-viewer-type="pdf"')
            ->assertSeeHtml('href="'.$this->url((int) $this->store->id, $document->id).'"')
            ->assertSeeHtml('data-viewer-scope')
            ->assertSeeHtml('data-viewer-action="verify"')
            ->assertSeeHtml('data-viewer-action="reject"')
            ->assertDontSee('a"><b>', false)
            ->call('verifyDocument', $document->id)
            ->assertDontSeeHtml('data-viewer-action="verify"')
            ->html();

        $this->assertStringNotContainsString('target="_blank"', $html);
        $this->assertTrue($document->fresh()->isVerified());
    }

    public function test_reject_needs_a_reason(): void
    {
        $document = $this->paper(SellerDocumentType::BankProof);
        $document->forceFill(['verified_at' => null])->save();

        Livewire::actingAs($this->admin)->test(SellerReview::class, ['id' => $this->store->id])
            ->call('askRejectDocument', $document->id)
            ->call('rejectDocument')
            ->assertHasErrors(['documentReason' => 'required'])
            ->set('documentReason', 'Cheque is not cancelled.')
            ->call('rejectDocument')
            ->assertHasNoErrors();

        $this->assertTrue($document->fresh()->isRejected());
    }

    public function test_another_sellers_document_is_not_listed_or_verified(): void
    {
        $rival = $this->buildRivalDocument();

        Livewire::actingAs($this->admin)->test(SellerReview::class, ['id' => $this->store->id])
            ->assertDontSeeHtml('/documents/'.$rival->id.'"')
            ->call('verifyDocument', $rival->id);

        $this->assertNull($rival->fresh()->verified_at);
    }

    public function test_the_route_streams_an_image_inline_for_admins(): void
    {
        $document = $this->withFile(SellerDocumentType::AadhaarFront, 'front.png', base64_decode(self::PNG));

        $response = $this->actingAs($this->admin)->get($this->url((int) $this->store->id, $document->id));

        $response->assertOk();
        $this->assertSame('image/png', $response->headers->get('Content-Type'));
        $this->assertStringStartsWith('inline', (string) $response->headers->get('Content-Disposition'));
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        $this->assertSame('SAMEORIGIN', $response->headers->get('X-Frame-Options'));
        $csp = (string) $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("frame-ancestors 'self'", $csp);
        $this->assertStringContainsString("default-src 'none'", $csp);
        $this->assertStringContainsString('sandbox', $csp);
    }

    public function test_the_route_streams_a_pdf_inline_without_a_sandbox(): void
    {
        $document = $this->withFile(SellerDocumentType::PanCardFront, 'pan.pdf', "%PDF-1.4\n%%EOF\n");

        $response = $this->actingAs($this->admin)->get($this->url((int) $this->store->id, $document->id));

        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringStartsWith('inline', (string) $response->headers->get('Content-Disposition'));
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        $this->assertStringNotContainsString('sandbox', (string) $response->headers->get('Content-Security-Policy'));
    }

    public function test_an_unexpected_file_type_is_downloaded_not_rendered(): void
    {
        $document = $this->withFile(SellerDocumentType::BankProof, 'proof.html', '<script>alert(1)</script>');

        $response = $this->actingAs($this->admin)->get($this->url((int) $this->store->id, $document->id));

        $this->assertSame('application/octet-stream', $response->headers->get('Content-Type'));
        $this->assertStringStartsWith('attachment', (string) $response->headers->get('Content-Disposition'));
    }

    public function test_the_route_refuses_non_admins_and_other_sellers_documents(): void
    {
        $document = $this->withFile(SellerDocumentType::AadhaarFront, 'front.png', base64_decode(self::PNG));
        $url = $this->url((int) $this->store->id, $document->id);

        $this->get($url)->assertRedirect(route('admin.login'));
        $this->actingAs($this->owner)->get($url)->assertForbidden();

        $rival = $this->buildRivalDocument();
        Storage::disk('local')->put($rival->path, '%PDF-1.4');

        $this->actingAs($this->admin)->get($this->url($this->store->id, $rival->id))->assertNotFound();
    }

    private function withFile(SellerDocumentType $type, string $name, string $bytes): SellerDocument
    {
        $document = $this->paper($type);
        $path = "seller-documents/{$this->store->id}/{$name}";
        Storage::disk('local')->put($path, $bytes);
        $document->forceFill(['path' => $path, 'original_name' => $name])->save();

        return $document;
    }

    private function url(int $seller, int $document): string
    {
        return route('admin.seller.document', ['seller' => $seller, 'document' => $document]);
    }

    private function paper(SellerDocumentType $type): SellerDocument
    {
        return $this->store->documents()->where('type', $type->value)->sole();
    }
}
